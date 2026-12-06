<?php

namespace App\Services;

use App\Models\AcademicPeriod;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Support\Carbon;

class LetterTemplateService
{
    /**
     * @var array<int, string>
     */
    private const INDONESIAN_MONTHS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * @return list<array{group: string, items: list<array{token: string, label: string}>}>
     */
    public function availablePlaceholders(): array
    {
        return [
            [
                'group' => 'Madrasah & Surat',
                'items' => [
                    ['token' => '{{nomor_surat}}', 'label' => 'Nomor Surat'],
                    ['token' => '{{tanggal_surat}}', 'label' => 'Tanggal Surat'],
                    ['token' => '{{nama_madrasah}}', 'label' => 'Nama Madrasah'],
                    ['token' => '{{nsm}}', 'label' => 'NSM'],
                    ['token' => '{{npsn}}', 'label' => 'NPSN'],
                    ['token' => '{{nama_kepala}}', 'label' => 'Nama Kepala Madrasah'],
                    ['token' => '{{nip_kepala}}', 'label' => 'NIP Kepala Madrasah'],
                    ['token' => '{{tahun_ajaran}}', 'label' => 'Tahun Pelajaran Aktif'],
                    ['token' => '{{semester}}', 'label' => 'Semester Aktif'],
                ],
            ],
            [
                'group' => 'Data Siswa',
                'items' => [
                    ['token' => '{{nama_siswa}}', 'label' => 'Nama Siswa'],
                    ['token' => '{{nism}}', 'label' => 'NISM'],
                    ['token' => '{{nisn}}', 'label' => 'NISN'],
                    ['token' => '{{ttl_siswa}}', 'label' => 'Tempat, Tgl Lahir Siswa'],
                    ['token' => '{{jenis_kelamin}}', 'label' => 'Jenis Kelamin Siswa'],
                    ['token' => '{{kelas_siswa}}', 'label' => 'Kelas / Rombel Aktif'],
                    ['token' => '{{alamat_siswa}}', 'label' => 'Alamat Siswa'],
                    ['token' => '{{nama_wali}}', 'label' => 'Nama Orang Tua / Wali'],
                ],
            ],
            [
                'group' => 'Data GTK / Pegawai',
                'items' => [
                    ['token' => '{{nama_guru}}', 'label' => 'Nama Guru / Pegawai'],
                    ['token' => '{{nip_guru}}', 'label' => 'NIP'],
                    ['token' => '{{nuptk_guru}}', 'label' => 'NUPTK'],
                    ['token' => '{{jabatan_guru}}', 'label' => 'Jabatan'],
                    ['token' => '{{telepon_guru}}', 'label' => 'Telepon GTK'],
                ],
            ],
            [
                'group' => 'Variabel Tambahan',
                'items' => [
                    ['token' => '{{keperluan}}', 'label' => 'Keperluan / Keterangan'],
                    ['token' => '{{acara}}', 'label' => 'Nama Acara / Agenda'],
                    ['token' => '{{hari_tanggal}}', 'label' => 'Hari, Tanggal'],
                    ['token' => '{{waktu}}', 'label' => 'Waktu'],
                    ['token' => '{{tempat}}', 'label' => 'Tempat'],
                ],
            ],
        ];
    }

    /**
     * @param  array<string, scalar|null>  $extra
     * @return array<string, string>
     */
    public function buildContext(
        ?SchoolProfile $school = null,
        ?Student $student = null,
        ?Teacher $teacher = null,
        array $extra = [],
    ): array {
        $school ??= SchoolProfile::current();
        $school?->loadMissing('headmaster');

        $activePeriod = AcademicPeriod::query()->where('is_active', true)->first();

        $headmasterName = $school?->headmaster->nama
            ?? $school->nama_kepala_madrasah
            ?? 'Kepala Madrasah';
        $headmasterNip = $school?->headmaster->nip ?? '-';

        $context = [
            'nomor_surat' => '(Nomor Surat Otomatis)',
            'tanggal_surat' => $this->formatIndonesianDate(Carbon::now()),
            'nama_madrasah' => $school->nama_sekolah ?? 'Madrasah',
            'nsm' => $school->nsm ?? '-',
            'npsn' => $school->npsn ?? '-',
            'jenjang' => $school->jenjang ?? '-',
            'alamat_madrasah' => $this->formatSchoolAddress($school),
            'kabupaten_madrasah' => $school->kabupaten ?? '-',
            'telepon_madrasah' => $school->telepon ?? '-',
            'email_madrasah' => $school->email ?? '-',
            'nama_kepala' => $headmasterName,
            'nip_kepala' => $headmasterNip,
            'tahun_ajaran' => $activePeriod->tahun_ajaran ?? '-',
            'semester' => $activePeriod->semester ?? '-',
            'nama_siswa' => '-',
            'nism' => '-',
            'nisn' => '-',
            'jenis_kelamin' => '-',
            'ttl_siswa' => '-',
            'alamat_siswa' => '-',
            'kelas_siswa' => '-',
            'nama_wali' => '-',
            'nama_guru' => '-',
            'nip_guru' => '-',
            'nuptk_guru' => '-',
            'jabatan_guru' => '-',
            'telepon_guru' => '-',
            'keperluan' => '-',
            'acara' => '-',
            'hari_tanggal' => '-',
            'waktu' => '-',
            'tempat' => '-',
        ];

        if ($student !== null) {
            $student->loadMissing(['enrollments.schoolClass', 'guardians']);
            $latestEnrollment = $student->enrollments
                ->sortByDesc('id')
                ->first();
            $primaryGuardian = $student->guardians->first();

            $ttl = trim(implode(', ', array_filter([
                $student->tempat_lahir,
                $student->tanggal_lahir !== null ? $this->formatIndonesianDate($student->tanggal_lahir) : null,
            ])));

            $context['nama_siswa'] = $student->nama;
            $context['nism'] = $student->nism ?: '-';
            $context['nisn'] = $student->nisn ?: '-';
            $context['jenis_kelamin'] = $student->jenis_kelamin === 'L' ? 'Laki-laki' : ($student->jenis_kelamin === 'P' ? 'Perempuan' : $student->jenis_kelamin);
            $context['ttl_siswa'] = $ttl !== '' ? $ttl : '-';
            $context['alamat_siswa'] = $student->alamat ?: '-';
            $context['kelas_siswa'] = $latestEnrollment?->schoolClass->nama ?? '-';
            $context['nama_wali'] = $primaryGuardian->full_name ?? '-';
        }

        if ($teacher !== null) {
            $context['nama_guru'] = $teacher->nama;
            $context['nip_guru'] = $teacher->nip ?: '-';
            $context['nuptk_guru'] = $teacher->nuptk ?: '-';
            $context['jabatan_guru'] = $teacher->jabatan ?: ($teacher->kategori_gtk === 'tenaga_kependidikan' ? 'Tenaga Kependidikan' : 'Guru');
            $context['telepon_guru'] = $teacher->telepon ?: '-';
        }

        foreach ($extra as $key => $value) {
            if ($value !== null && trim((string) $value) !== '') {
                $context[(string) $key] = (string) $value;
            }
        }

        return $context;
    }

    /**
     * @param  array<string, string>  $context
     */
    public function renderText(string $template, array $context): string
    {
        $replacements = [];
        foreach ($context as $key => $value) {
            $replacements['{{'.$key.'}}'] = $value;
        }

        return strtr($template, $replacements);
    }

    /**
     * @param  array<string, string>  $context
     */
    public function renderHtml(string $templateHtml, array $context): string
    {
        $replacements = [];
        foreach ($context as $key => $value) {
            $replacements['{{'.$key.'}}'] = nl2br(e($value));
        }

        return $this->sanitizeHtml(strtr($templateHtml, $replacements));
    }

    public function sanitizeHtml(string $html): string
    {
        // Strip script/iframe/object/embed/style tags and their contents
        $clean = preg_replace('/<(script|iframe|object|embed|form)\b[^>]*>.*?<\/\1>/is', '', $html) ?? $html;
        $clean = preg_replace('/<(script|iframe|object|embed|input|button)\b[^>]*\/?>/is', '', $clean) ?? $clean;
        // Strip inline event handlers (onclick, onerror, onload, etc.)
        $clean = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
        // Neutralize javascript: URIs
        $clean = preg_replace('/javascript\s*:/i', '', $clean) ?? $clean;

        return trim($clean);
    }

    public function formatIndonesianDate(Carbon|string|null $date): string
    {
        if ($date === null || $date === '') {
            return '-';
        }

        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);
        $monthNum = (int) $carbon->format('n');
        $month = self::INDONESIAN_MONTHS[$monthNum];

        return sprintf('%d %s %d', (int) $carbon->format('j'), $month, (int) $carbon->format('Y'));
    }

    private function formatSchoolAddress(?SchoolProfile $school): string
    {
        if ($school === null) {
            return '-';
        }

        $parts = array_filter([
            $school->alamat,
            $school->desa ? 'Desa/Kel. '.$school->desa : null,
            $school->kecamatan ? 'Kec. '.$school->kecamatan : null,
            $school->kabupaten,
            $school->provinsi,
            $school->kode_pos,
        ]);

        return $parts !== [] ? implode(', ', $parts) : '-';
    }
}
