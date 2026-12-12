<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\AcademicPeriod;
use App\Models\Document;
use App\Models\IncomingLetter;
use App\Models\InventoryItem;
use App\Models\InventoryLoan;
use App\Models\LetterDisposition;
use App\Models\LetterRequest;
use App\Models\OutgoingLetter;
use App\Models\SchoolAgenda;
use App\Models\SchoolClass;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentBill;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\User;

class AiToolRegistry
{
    public function __construct(
        private FinanceService $financeService,
    ) {}

    /**
     * OpenAI-compatible tool definitions filtered by the user's RBAC roles.
     *
     * @return list<array<string, mixed>>
     */
    public function definitionsFor(User $user): array
    {
        $definitions = [
            'get_school_overview' => $this->toolDef(
                'get_school_overview',
                'Mengambil ringkasan profil madrasah, periode akademik aktif, jumlah siswa aktif, GTK aktif, dan rombel.',
                []
            ),
            'get_attendance_summary' => $this->toolDef(
                'get_attendance_summary',
                'Mengambil ringkasan kehadiran siswa dan GTK hari ini (hadir, terlambat, sakit, izin, alpha).',
                [
                    'date' => [
                        'type' => 'string',
                        'description' => 'Tanggal format YYYY-MM-DD (opsional, default hari ini).',
                    ],
                ]
            ),
            'get_correspondence_summary' => $this->toolDef(
                'get_correspondence_summary',
                'Mengambil disposisi tertunda milik pengguna, agenda kegiatan terdekat, dan (untuk staf TU/pimpinan) statistik surat masuk/keluar bulan ini serta layanan surat pending.',
                []
            ),
            'get_finance_summary' => $this->toolDef(
                'get_finance_summary',
                'Mengambil ringkasan saldo per sumber dana (BOS, Komite, Kas Operasional) dan total tagihan SPP belum lunas.',
                []
            ),
            'get_inventory_summary' => $this->toolDef(
                'get_inventory_summary',
                'Mengambil ringkasan aset inventaris sarpras (total barang, barang rusak, dan peminjaman aktif).',
                []
            ),
            'search_documents' => $this->toolDef(
                'search_documents',
                'Mencari metadata dokumen arsip digital madrasah berdasarkan kata kunci judul/nomor/deskripsi.',
                [
                    'query' => [
                        'type' => 'string',
                        'description' => 'Kata kunci pencarian dokumen arsip.',
                    ],
                ],
                ['query']
            ),
        ];

        $tools = [];
        foreach ($definitions as $name => $definition) {
            if ($this->canUseTool($user, $name)) {
                $tools[] = $definition;
            }
        }

        return $tools;
    }

    /**
     * Execute a single curated read-only tool with strict RBAC validation.
     *
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function execute(User $user, string $name, array $arguments = []): array
    {
        if (! array_key_exists($name, self::TOOL_ROLES)) {
            return ['error' => "Tool '{$name}' tidak dikenali."];
        }

        if (! $this->canUseTool($user, $name)) {
            return ['error' => 'Akses ditolak: peran Anda tidak memiliki izin mengakses data ini.'];
        }

        return match ($name) {
            'get_school_overview' => $this->getSchoolOverview(),
            'get_attendance_summary' => $this->getAttendanceSummary(
                isset($arguments['date']) && is_string($arguments['date']) ? $arguments['date'] : null
            ),
            'get_correspondence_summary' => $this->getCorrespondenceSummary($user),
            'get_finance_summary' => $this->getFinanceSummary(),
            'get_inventory_summary' => $this->getInventorySummary(),
            'search_documents' => $this->searchDocuments(
                isset($arguments['query']) && is_string($arguments['query']) ? $arguments['query'] : ''
            ),
        };
    }

    /**
     * Roles allowed per tool, mirrored from the route middleware of the
     * corresponding module in routes/web.php so the assistant can never
     * expose data the user cannot open directly.
     *
     * @var array<string, list<UserRole>>
     */
    private const TOOL_ROLES = [
        'get_school_overview' => [
            UserRole::SuperAdmin, UserRole::Headmaster, UserRole::Operator, UserRole::HeadOfAdministration,
            UserRole::Teacher, UserRole::Treasurer, UserRole::Staff,
        ],
        // attendance/recap
        'get_attendance_summary' => [
            UserRole::SuperAdmin, UserRole::Headmaster, UserRole::Operator, UserRole::HeadOfAdministration,
            UserRole::Staff, UserRole::Teacher,
        ],
        // administration/dispositions (letter statistics are filtered further inside the tool)
        'get_correspondence_summary' => [
            UserRole::SuperAdmin, UserRole::Headmaster, UserRole::Operator, UserRole::HeadOfAdministration,
            UserRole::Staff, UserRole::Teacher, UserRole::Treasurer,
        ],
        // finance/*
        'get_finance_summary' => [
            UserRole::SuperAdmin, UserRole::Headmaster, UserRole::Treasurer, UserRole::Operator,
            UserRole::HeadOfAdministration,
        ],
        // inventory/*
        'get_inventory_summary' => [
            UserRole::SuperAdmin, UserRole::Headmaster, UserRole::Operator, UserRole::HeadOfAdministration,
            UserRole::Staff, UserRole::Teacher, UserRole::Treasurer,
        ],
        // archive/documents
        'search_documents' => [
            UserRole::SuperAdmin, UserRole::Headmaster, UserRole::Operator,
        ],
    ];

    /**
     * Roles that may open incoming/outgoing letters and see leaders-only agendas.
     *
     * @var list<UserRole>
     */
    private const CORRESPONDENCE_MANAGER_ROLES = [
        UserRole::SuperAdmin, UserRole::Headmaster, UserRole::Operator, UserRole::HeadOfAdministration,
        UserRole::Staff,
    ];

    public function canUseTool(User $user, string $name): bool
    {
        $roles = self::TOOL_ROLES[$name] ?? [];

        return $roles !== [] && $user->hasAnyRole($roles);
    }

    public function canAccessFinance(User $user): bool
    {
        return $this->canUseTool($user, 'get_finance_summary');
    }

    /**
     * @param  array<string, array<string, mixed>>  $properties
     * @param  list<string>  $required
     * @return array<string, mixed>
     */
    private function toolDef(string $name, string $description, array $properties, array $required = []): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => $name,
                'description' => $description,
                'parameters' => [
                    'type' => 'object',
                    'properties' => (object) $properties,
                    'required' => $required,
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function getSchoolOverview(): array
    {
        $school = SchoolProfile::current();
        $period = AcademicPeriod::active();

        return [
            'nama_madrasah' => $school !== null ? $school->nama_sekolah : 'Belum diatur',
            'nsm' => $school?->nsm,
            'npsn' => $school?->npsn,
            'jenjang' => $school?->jenjang,
            'status_madrasah' => $school?->status_madrasah,
            'akreditasi' => $school?->akreditasi,
            'periode_aktif' => $period ? "{$period->tahun_ajaran} ({$period->semester})" : null,
            'jumlah_siswa_aktif' => Student::query()->where('status', 'aktif')->count(),
            'jumlah_gtk_aktif' => Teacher::query()->where('status', 'aktif')->count(),
            'jumlah_rombel' => $period
                ? SchoolClass::query()->where('academic_period_id', $period->id)->count()
                : SchoolClass::query()->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function getAttendanceSummary(?string $date): array
    {
        $targetDate = ($date !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1)
            ? $date
            : now()->toDateString();

        $studentCounts = StudentAttendance::query()
            ->whereDate('date', $targetDate)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $teacherCounts = TeacherAttendance::query()
            ->whereDate('date', $targetDate)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return [
            'tanggal' => $targetDate,
            'siswa' => $studentCounts,
            'gtk' => $teacherCounts,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function getCorrespondenceSummary(User $user): array
    {
        $monthStart = now()->startOfMonth()->toDateString();

        $pendingDispositions = LetterDisposition::query()
            ->where('to_user_id', $user->id)
            ->where('status', '!=', 'completed')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(fn (LetterDisposition $d): array => [
                'id' => $d->id,
                'instruksi' => $d->instruction,
                'status' => $d->status,
                'tenggat' => $d->due_date?->format('Y-m-d'),
            ])
            ->all();

        $isManager = $user->hasAnyRole(self::CORRESPONDENCE_MANAGER_ROLES);

        $upcomingAgendas = SchoolAgenda::query()
            ->whereIn('visibility', $isManager ? ['all', 'staff_only', 'leaders_only'] : ['all', 'staff_only'])
            ->where('start_at', '>=', now()->startOfDay())
            ->orderBy('start_at')
            ->limit(5)
            ->get()
            ->map(fn (SchoolAgenda $a): array => [
                'judul' => $a->title,
                'kategori' => $a->category,
                'waktu' => $a->start_at->format('Y-m-d H:i'),
                'lokasi' => $a->location,
            ])
            ->all();

        $summary = [
            'disposisi_tertunda_saya' => $pendingDispositions,
            'agenda_terdekat' => $upcomingAgendas,
        ];

        if ($isManager) {
            $summary['surat_masuk_bulan_ini'] = IncomingLetter::query()->where('received_date', '>=', $monthStart)->count();
            $summary['surat_keluar_bulan_ini'] = OutgoingLetter::query()->where('letter_date', '>=', $monthStart)->count();
            $summary['layanan_surat_pending'] = LetterRequest::query()->where('status', 'pending')->count();
        }

        return $summary;
    }

    /**
     * @return array<string, mixed>
     */
    private function getFinanceSummary(): array
    {
        $funds = $this->financeService->fundSummaries();
        $totalBalance = array_sum(array_column($funds, 'balance'));

        $unpaidQuery = StudentBill::query()->whereIn('status', ['unpaid', 'partial']);
        $unpaidCount = (clone $unpaidQuery)->count();
        $unpaidAmount = (float) ((clone $unpaidQuery)
            ->selectRaw('COALESCE(SUM(amount - paid_amount), 0) as total')
            ->value('total') ?? 0);

        return [
            'total_saldo_kas' => (int) round($totalBalance),
            'rincian_kas' => array_map(fn (array $f): array => [
                'kode' => $f['code'],
                'nama' => $f['name'],
                'saldo' => (int) round((float) $f['balance']),
            ], $funds),
            'tagihan_belum_lunas' => $unpaidCount,
            'total_piutang_spp' => (int) round($unpaidAmount),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function getInventorySummary(): array
    {
        return [
            'total_jenis_barang' => InventoryItem::query()->count(),
            'total_unit_barang' => (int) InventoryItem::query()->sum('quantity'),
            'barang_rusak_ringan' => InventoryItem::query()->where('condition', 'rusak_ringan')->count(),
            'barang_rusak_berat' => InventoryItem::query()->where('condition', 'rusak_berat')->count(),
            'peminjaman_aktif' => InventoryLoan::query()->where('status', 'borrowed')->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function searchDocuments(string $query): array
    {
        $term = trim($query);
        $docs = Document::query()
            ->when($term !== '', function ($q) use ($term): void {
                $q->where(function ($sub) use ($term): void {
                    $sub->where('title', 'like', "%{$term}%")
                        ->orWhere('document_number', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%");
                });
            })
            ->orderByDesc('created_at')
            ->limit(8)
            ->get()
            ->map(fn (Document $d): array => [
                'id' => $d->id,
                'judul' => $d->title,
                'nomor' => $d->document_number,
                'tanggal' => $d->document_date?->format('Y-m-d'),
                'nama_file' => $d->file_name,
            ])
            ->all();

        return [
            'kata_kunci' => $term,
            'hasil' => $docs,
        ];
    }
}
