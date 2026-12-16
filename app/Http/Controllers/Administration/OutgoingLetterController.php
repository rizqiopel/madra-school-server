<?php

namespace App\Http\Controllers\Administration;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\LetterClassification;
use App\Models\LetterTemplate;
use App\Models\OutgoingLetter;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\AuditService;
use App\Services\LetterNumberingService;
use App\Services\LetterPdfService;
use App\Services\LetterTemplateService;
use Database\Seeders\DocumentCategorySeeder;
use Database\Seeders\LetterDefaultsSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OutgoingLetterController extends Controller
{
    public function __construct(
        private readonly LetterNumberingService $numbering,
        private readonly LetterTemplateService $templateService,
        private readonly LetterPdfService $pdfService,
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        if (! LetterClassification::query()->exists()) {
            (new LetterDefaultsSeeder)->run();
        }

        $statusFilter = trim((string) $request->query('status', ''));
        $yearFilter = $request->integer('year');

        $school = SchoolProfile::current();
        $school?->loadMissing('headmaster');
        $defaultSifat = $this->numbering->defaultNatureCode();

        $letters = OutgoingLetter::query()
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->when($yearFilter > 0, fn ($q) => $q->where('sequence_year', $yearFilter))
            ->with(['classification:id,code,name', 'template:id,code,name', 'creator:id,name'])
            ->orderByDesc('letter_date')
            ->orderByDesc('id')
            ->get()
            ->map(function (OutgoingLetter $l) use ($school, $defaultSifat): array {
                $meta = is_array($l->metadata_json) ? $l->metadata_json : [];
                $sifatCode = is_string($meta['sifat_code'] ?? null) ? $meta['sifat_code'] : $defaultSifat;
                $sifatLabel = is_string($meta['sifat_label'] ?? null)
                    ? $meta['sifat_label']
                    : $this->numbering->natureLabel($sifatCode);

                return [
                    'id' => $l->id,
                    'letter_number' => $l->letter_number,
                    'letter_date' => $l->letter_date->format('Y-m-d'),
                    'classification_id' => $l->classification_id,
                    'classification_label' => $l->classification
                        ? "{$l->classification->code} — {$l->classification->name}"
                        : '—',
                    'template_id' => $l->template_id,
                    'template_name' => $l->template->name ?? null,
                    'recipient' => $l->recipient,
                    'subject' => $l->subject,
                    'body_html' => $l->body_html,
                    'status' => $l->status,
                    'signed_by_name' => $l->signed_by_name,
                    'signed_by_nip' => $l->signed_by_nip,
                    'signed_by_title' => $l->signed_by_title,
                    'signers' => $this->pdfService->resolveSigners($l, $school),
                    'sifat_code' => $sifatCode,
                    'sifat_label' => $sifatLabel,
                    'numbering_mode' => is_string($meta['numbering_mode'] ?? null) ? $meta['numbering_mode'] : 'auto',
                    'number_format_override' => is_string($meta['number_format_override'] ?? null) ? $meta['number_format_override'] : null,
                    'custom_letter_number' => is_string($meta['custom_letter_number'] ?? null) ? $meta['custom_letter_number'] : null,
                    'archive_document_id' => $l->archive_document_id,
                    'creator_name' => $l->creator->name ?? '—',
                ];
            });

        $years = OutgoingLetter::query()
            ->whereNotNull('sequence_year')
            ->select('sequence_year')
            ->distinct()
            ->orderByDesc('sequence_year')
            ->pluck('sequence_year')
            ->values();

        return Inertia::render('administration/outgoing-letters/index', [
            'letters' => $letters,
            'classifications' => LetterClassification::query()
                ->where('is_active', true)
                ->orderBy('code')
                ->get(['id', 'code', 'name']),
            'templates' => LetterTemplate::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'code', 'name', 'category', 'classification_id', 'subject_template', 'body_template']),
            'students' => Student::query()
                ->where('status', 'aktif')
                ->orderBy('nama')
                ->get(['id', 'nama', 'nism', 'nisn']),
            'teachers' => Teacher::query()
                ->where('status', 'aktif')
                ->orderBy('nama')
                ->get(['id', 'nama', 'nip', 'jabatan']),
            'defaultSigner' => [
                'name' => $school?->headmaster->nama ?? $school->nama_kepala_madrasah ?? 'Kepala Madrasah',
                'nip' => $school?->headmaster->nip ?? '',
                'title' => 'Kepala Madrasah',
            ],
            'numberingConfig' => [
                'format' => $this->numbering->numberFormat(),
                'institution_code' => $this->numbering->institutionCode(),
                'sequence_padding' => $this->numbering->sequencePadding(),
                'sequence_start' => $this->numbering->sequenceStart(),
                'reset_mode' => $this->numbering->resetMode(),
                'default_nature' => $defaultSifat,
                'academic_year' => $this->numbering->activeAcademicYearSlug(),
                'next_sequence' => $this->numbering->nextOutgoingSequence()['sequence'],
                'presets' => $this->numbering->presets(),
                'nature_options' => $this->numbering->natureOptions(),
            ],
            'years' => $years,
            'filters' => [
                'status' => $statusFilter,
                'year' => $yearFilter ?: null,
            ],
            'canManage' => $this->canManage($request->user()),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'letter_date' => ['required', 'date'],
            'classification_id' => ['nullable', 'integer', 'exists:letter_classifications,id'],
            'template_id' => ['nullable', 'integer', 'exists:letter_templates,id'],
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'recipient' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'body_html' => ['required', 'string'],
            'keperluan' => ['nullable', 'string', 'max:1000'],
            'acara' => ['nullable', 'string', 'max:255'],
            'hari_tanggal' => ['nullable', 'string', 'max:120'],
            'waktu' => ['nullable', 'string', 'max:120'],
            'tempat' => ['nullable', 'string', 'max:200'],
            'sifat_code' => ['nullable', 'in:B,P,S,R'],
            'numbering_mode' => ['nullable', 'in:auto,manual'],
            'number_format_override' => ['nullable', 'string', 'max:120'],
            'custom_letter_number' => [
                'nullable',
                'string',
                'max:120',
                'unique:outgoing_letters,letter_number',
                Rule::requiredIf(fn (): bool => $request->boolean('issue_now') && $request->input('numbering_mode') === 'manual'),
            ],
            'signed_by_name' => ['nullable', 'string', 'max:150'],
            'signed_by_nip' => ['nullable', 'string', 'max:50'],
            'signed_by_title' => ['nullable', 'string', 'max:100'],
            'signers' => ['nullable', 'array', 'min:1', 'max:4'],
            'signers.*.prefix' => ['nullable', 'string', 'max:100'],
            'signers.*.title' => ['required_with:signers', 'string', 'max:120'],
            'signers.*.name' => ['required_with:signers', 'string', 'max:150'],
            'signers.*.nip' => ['nullable', 'string', 'max:50'],
            'issue_now' => ['boolean'],
        ], [
            'recipient.required' => 'Tujuan / penerima surat wajib diisi.',
            'subject.required' => 'Perihal surat wajib diisi.',
            'body_html.required' => 'Isi surat wajib diisi.',
            'custom_letter_number.required' => 'Nomor surat manual wajib diisi jika memilih penomoran manual saat terbit.',
            'custom_letter_number.unique' => 'Nomor surat tersebut sudah digunakan oleh surat lain.',
            'signers.*.title.required_with' => 'Jabatan setiap penandatangan wajib diisi.',
            'signers.*.name.required_with' => 'Nama setiap penandatangan wajib diisi.',
        ]);

        $issueNow = (bool) ($validated['issue_now'] ?? false);
        $classification = isset($validated['classification_id'])
            ? LetterClassification::query()->find((int) $validated['classification_id'])
            : null;
        $student = isset($validated['student_id']) ? Student::query()->find((int) $validated['student_id']) : null;
        $teacher = isset($validated['teacher_id']) ? Teacher::query()->find((int) $validated['teacher_id']) : null;
        $school = SchoolProfile::current();
        $school?->loadMissing('headmaster');

        $letter = DB::transaction(function () use ($validated, $issueNow, $classification, $student, $teacher, $school, $request): OutgoingLetter {
            $sequence = null;
            $year = null;
            $letterNumber = null;
            $verificationToken = null;

            $sifatCode = is_string($validated['sifat_code'] ?? null)
                ? $validated['sifat_code']
                : $this->numbering->defaultNatureCode();
            $numberingMode = ($validated['numbering_mode'] ?? 'auto') === 'manual' ? 'manual' : 'auto';
            $formatOverride = is_string($validated['number_format_override'] ?? null) && trim($validated['number_format_override']) !== ''
                ? trim($validated['number_format_override'])
                : null;
            $customNumber = is_string($validated['custom_letter_number'] ?? null) && trim($validated['custom_letter_number']) !== ''
                ? trim($validated['custom_letter_number'])
                : null;

            if ($issueNow) {
                if ($numberingMode === 'manual' && $customNumber !== null) {
                    $letterNumber = $customNumber;
                } else {
                    $generated = $this->numbering->nextOutgoingNumber(
                        classification: $classification,
                        date: $validated['letter_date'],
                        formatOverride: $formatOverride,
                        sifatCode: $sifatCode,
                    );
                    $sequence = $generated['sequence'];
                    $year = $generated['year'];
                    $letterNumber = $generated['letter_number'];
                }
                $verificationToken = Str::random(32);
            }

            $signers = $this->pdfService->normalizeSignerList(
                rawSigners: $validated['signers'] ?? null,
                fallbackName: $validated['signed_by_name'] ?? null,
                fallbackNip: $validated['signed_by_nip'] ?? null,
                fallbackTitle: $validated['signed_by_title'] ?? null,
                school: $school,
            );
            $primarySigner = $signers[0];

            $context = $this->templateService->buildContext(
                school: $school,
                student: $student,
                teacher: $teacher,
                extra: [
                    'nomor_surat' => $letterNumber ?? '(Draft)',
                    'tanggal_surat' => $this->templateService->formatIndonesianDate($validated['letter_date']),
                    'keperluan' => $validated['keperluan'] ?? null,
                    'acara' => $validated['acara'] ?? null,
                    'hari_tanggal' => $validated['hari_tanggal'] ?? null,
                    'waktu' => $validated['waktu'] ?? null,
                    'tempat' => $validated['tempat'] ?? null,
                ],
            );

            $subject = $this->templateService->renderText($validated['subject'], $context);
            $bodyHtml = $this->templateService->renderHtml($validated['body_html'], $context);

            return OutgoingLetter::query()->create([
                'sequence_number' => $sequence,
                'sequence_year' => $year,
                'letter_number' => $letterNumber,
                'letter_date' => $validated['letter_date'],
                'classification_id' => $classification?->id,
                'template_id' => $validated['template_id'] ?? null,
                'recipient' => trim($validated['recipient']),
                'subject' => $subject,
                'body_html' => $bodyHtml,
                'metadata_json' => [
                    'student_id' => $student?->id,
                    'teacher_id' => $teacher?->id,
                    'sifat_code' => $sifatCode,
                    'sifat_label' => $this->numbering->natureLabel($sifatCode),
                    'numbering_mode' => $numberingMode,
                    'number_format_override' => $formatOverride,
                    'custom_letter_number' => $issueNow ? null : $customNumber,
                    'signers' => $signers,
                ],
                'status' => $issueNow ? 'final' : 'draft',
                'signed_by_name' => $primarySigner['name'],
                'signed_by_nip' => $primarySigner['nip'] !== '' ? $primarySigner['nip'] : null,
                'signed_by_title' => $primarySigner['title'],
                'verification_token' => $verificationToken,
                'created_by' => $request->user()?->id,
            ]);
        });

        $this->audit->record('create', 'administration', $letter, null, [
            'letter_number' => $letter->letter_number,
            'subject' => $letter->subject,
            'status' => $letter->status,
        ]);

        $msg = $letter->letter_number
            ? "Surat keluar {$letter->letter_number} berhasil diterbitkan."
            : 'Draft surat keluar berhasil disimpan.';

        return back()->with('status', $msg);
    }

    public function update(Request $request, OutgoingLetter $outgoingLetter): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'letter_date' => ['required', 'date'],
            'classification_id' => ['nullable', 'integer', 'exists:letter_classifications,id'],
            'letter_number' => ['nullable', 'string', 'max:120', Rule::unique('outgoing_letters', 'letter_number')->ignore($outgoingLetter->id)],
            'recipient' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'body_html' => ['required', 'string'],
            'status' => ['required', 'in:draft,final,sent,archived'],
            'sifat_code' => ['nullable', 'in:B,P,S,R'],
            'numbering_mode' => ['nullable', 'in:auto,manual'],
            'number_format_override' => ['nullable', 'string', 'max:120'],
            'custom_letter_number' => ['nullable', 'string', 'max:120', Rule::unique('outgoing_letters', 'letter_number')->ignore($outgoingLetter->id)],
            'signed_by_name' => ['nullable', 'string', 'max:150'],
            'signed_by_nip' => ['nullable', 'string', 'max:50'],
            'signed_by_title' => ['nullable', 'string', 'max:100'],
            'signers' => ['nullable', 'array', 'min:1', 'max:4'],
            'signers.*.prefix' => ['nullable', 'string', 'max:100'],
            'signers.*.title' => ['required_with:signers', 'string', 'max:120'],
            'signers.*.name' => ['required_with:signers', 'string', 'max:150'],
            'signers.*.nip' => ['nullable', 'string', 'max:50'],
        ], [
            'letter_number.unique' => 'Nomor surat tersebut sudah digunakan oleh surat lain.',
            'custom_letter_number.unique' => 'Nomor surat tersebut sudah digunakan oleh surat lain.',
            'signers.*.title.required_with' => 'Jabatan setiap penandatangan wajib diisi.',
            'signers.*.name.required_with' => 'Nama setiap penandatangan wajib diisi.',
        ]);

        $existingMeta = is_array($outgoingLetter->metadata_json) ? $outgoingLetter->metadata_json : [];
        $effectiveNumberingMode = ($validated['numbering_mode'] ?? $existingMeta['numbering_mode'] ?? 'auto') === 'manual'
            ? 'manual'
            : 'auto';

        if ($outgoingLetter->letter_number === null && $validated['status'] !== 'draft' && $effectiveNumberingMode === 'manual') {
            $manualCandidate = trim((string) ($validated['custom_letter_number'] ?? $validated['letter_number'] ?? $existingMeta['custom_letter_number'] ?? ''));
            if ($manualCandidate === '') {
                return back()->withErrors([
                    'custom_letter_number' => 'Nomor surat manual wajib diisi sebelum menerbitkan surat.',
                ]);
            }
        }

        $classification = isset($validated['classification_id'])
            ? LetterClassification::query()->find((int) $validated['classification_id'])
            : $outgoingLetter->classification;

        $school = SchoolProfile::current();
        $school?->loadMissing('headmaster');

        DB::transaction(function () use ($outgoingLetter, $validated, $classification, $school, $existingMeta, $effectiveNumberingMode): void {
            $bodyHtml = $this->templateService->sanitizeHtml($validated['body_html']);
            $meta = $existingMeta;

            $sifatCode = is_string($validated['sifat_code'] ?? null)
                ? $validated['sifat_code']
                : (is_string($meta['sifat_code'] ?? null) ? $meta['sifat_code'] : $this->numbering->defaultNatureCode());
            $meta['sifat_code'] = $sifatCode;
            $meta['sifat_label'] = $this->numbering->natureLabel($sifatCode);
            $meta['numbering_mode'] = $effectiveNumberingMode;

            $formatOverride = array_key_exists('number_format_override', $validated)
                ? (is_string($validated['number_format_override']) && trim($validated['number_format_override']) !== '' ? trim($validated['number_format_override']) : null)
                : (is_string($meta['number_format_override'] ?? null) ? $meta['number_format_override'] : null);
            $meta['number_format_override'] = $formatOverride;

            $customNumber = array_key_exists('custom_letter_number', $validated)
                ? (is_string($validated['custom_letter_number']) && trim($validated['custom_letter_number']) !== '' ? trim($validated['custom_letter_number']) : null)
                : (is_string($meta['custom_letter_number'] ?? null) ? $meta['custom_letter_number'] : null);

            $updateData = [
                'letter_date' => $validated['letter_date'],
                'classification_id' => $classification?->id,
                'recipient' => trim($validated['recipient']),
                'subject' => trim($validated['subject']),
                'body_html' => $bodyHtml,
                'status' => $validated['status'],
                'signed_by_name' => $validated['signed_by_name'] ?? $outgoingLetter->signed_by_name,
                'signed_by_nip' => $validated['signed_by_nip'] ?? $outgoingLetter->signed_by_nip,
                'signed_by_title' => $validated['signed_by_title'] ?? $outgoingLetter->signed_by_title,
            ];

            if (isset($validated['signers']) && is_array($validated['signers'])) {
                $signers = $this->pdfService->normalizeSignerList(
                    rawSigners: $validated['signers'],
                    fallbackName: $validated['signed_by_name'] ?? $outgoingLetter->signed_by_name,
                    fallbackNip: $validated['signed_by_nip'] ?? $outgoingLetter->signed_by_nip,
                    fallbackTitle: $validated['signed_by_title'] ?? $outgoingLetter->signed_by_title,
                    school: $school,
                );
                $meta['signers'] = $signers;
                $updateData['signed_by_name'] = $signers[0]['name'];
                $updateData['signed_by_nip'] = $signers[0]['nip'] !== '' ? $signers[0]['nip'] : null;
                $updateData['signed_by_title'] = $signers[0]['title'];
            } elseif (
                (isset($validated['signed_by_name']) || isset($validated['signed_by_title']) || isset($validated['signed_by_nip']))
                && (! isset($meta['signers']) || ! is_array($meta['signers']) || count($meta['signers']) <= 1)
            ) {
                $meta['signers'] = $this->pdfService->normalizeSignerList(
                    rawSigners: null,
                    fallbackName: $updateData['signed_by_name'],
                    fallbackNip: $updateData['signed_by_nip'],
                    fallbackTitle: $updateData['signed_by_title'],
                    school: $school,
                );
            }

            if ($outgoingLetter->letter_number !== null) {
                $newNumber = is_string($validated['letter_number'] ?? null) && trim($validated['letter_number']) !== ''
                    ? trim($validated['letter_number'])
                    : null;
                if ($newNumber !== null && $newNumber !== $outgoingLetter->letter_number) {
                    $updateData['letter_number'] = $newNumber;
                    if (str_contains($bodyHtml, $outgoingLetter->letter_number)) {
                        $updateData['body_html'] = str_replace($outgoingLetter->letter_number, $newNumber, $bodyHtml);
                    }
                }
            } elseif ($validated['status'] !== 'draft') {
                $manualCandidate = $customNumber ?? (is_string($validated['letter_number'] ?? null) && trim($validated['letter_number']) !== '' ? trim($validated['letter_number']) : null);
                if ($effectiveNumberingMode === 'manual' && $manualCandidate !== null) {
                    $updateData['sequence_number'] = null;
                    $updateData['sequence_year'] = null;
                    $updateData['letter_number'] = $manualCandidate;
                    $updateData['verification_token'] = Str::random(32);
                    $updateData['body_html'] = str_replace(
                        ['{{nomor_surat}}', '(Draft)'],
                        $manualCandidate,
                        $bodyHtml,
                    );
                    $customNumber = null;
                } else {
                    $generated = $this->numbering->nextOutgoingNumber(
                        classification: $classification,
                        date: $validated['letter_date'],
                        formatOverride: $formatOverride,
                        sifatCode: $sifatCode,
                    );
                    $updateData['sequence_number'] = $generated['sequence'];
                    $updateData['sequence_year'] = $generated['year'];
                    $updateData['letter_number'] = $generated['letter_number'];
                    $updateData['verification_token'] = Str::random(32);
                    $updateData['body_html'] = str_replace(
                        ['{{nomor_surat}}', '(Draft)'],
                        $generated['letter_number'],
                        $bodyHtml,
                    );
                }
            }

            $meta['custom_letter_number'] = $customNumber;
            $updateData['metadata_json'] = $meta;

            $outgoingLetter->update($updateData);
        });

        $this->audit->record('update', 'administration', $outgoingLetter, null, [
            'letter_number' => $outgoingLetter->letter_number,
            'status' => $outgoingLetter->status,
        ]);

        return back()->with('status', 'Surat keluar berhasil diperbarui.');
    }

    public function issue(Request $request, OutgoingLetter $outgoingLetter): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        if ($outgoingLetter->letter_number !== null) {
            return back()->with('status', "Surat sudah memiliki nomor resmi: {$outgoingLetter->letter_number}.");
        }

        $meta = is_array($outgoingLetter->metadata_json) ? $outgoingLetter->metadata_json : [];
        $numberingMode = ($meta['numbering_mode'] ?? 'auto') === 'manual' ? 'manual' : 'auto';
        $customNumber = is_string($meta['custom_letter_number'] ?? null) && trim($meta['custom_letter_number']) !== ''
            ? trim($meta['custom_letter_number'])
            : null;

        if ($numberingMode === 'manual' && $customNumber !== null) {
            $duplicate = OutgoingLetter::query()
                ->where('letter_number', $customNumber)
                ->where('id', '!=', $outgoingLetter->id)
                ->exists();

            if ($duplicate) {
                return back()->withErrors([
                    'custom_letter_number' => 'Nomor surat manual sudah digunakan oleh surat lain.',
                ]);
            }
        }

        DB::transaction(function () use ($outgoingLetter, $meta, $numberingMode, $customNumber): void {
            if ($numberingMode === 'manual' && $customNumber !== null) {
                $updatedMeta = $meta;
                $updatedMeta['custom_letter_number'] = null;

                $outgoingLetter->update([
                    'sequence_number' => null,
                    'sequence_year' => null,
                    'letter_number' => $customNumber,
                    'status' => 'final',
                    'verification_token' => Str::random(32),
                    'metadata_json' => $updatedMeta,
                    'body_html' => str_replace(
                        ['{{nomor_surat}}', '(Draft)'],
                        $customNumber,
                        $outgoingLetter->body_html,
                    ),
                ]);

                return;
            }

            $formatOverride = is_string($meta['number_format_override'] ?? null) && trim($meta['number_format_override']) !== ''
                ? trim($meta['number_format_override'])
                : null;
            $sifatCode = is_string($meta['sifat_code'] ?? null) ? $meta['sifat_code'] : null;

            $generated = $this->numbering->nextOutgoingNumber(
                classification: $outgoingLetter->classification,
                date: $outgoingLetter->letter_date,
                formatOverride: $formatOverride,
                sifatCode: $sifatCode,
            );

            $outgoingLetter->update([
                'sequence_number' => $generated['sequence'],
                'sequence_year' => $generated['year'],
                'letter_number' => $generated['letter_number'],
                'status' => 'final',
                'verification_token' => Str::random(32),
                'body_html' => str_replace(
                    ['{{nomor_surat}}', '(Draft)'],
                    $generated['letter_number'],
                    $outgoingLetter->body_html,
                ),
            ]);
        });

        $outgoingLetter->refresh();
        $this->audit->record('update', 'administration', $outgoingLetter, null, [
            'action' => 'issue_number',
            'letter_number' => $outgoingLetter->letter_number,
        ]);

        return back()->with('status', "Nomor surat {$outgoingLetter->letter_number} berhasil diterbitkan.");
    }

    public function pdf(Request $request, OutgoingLetter $outgoingLetter): HttpResponse
    {
        $user = $request->user();
        if (! $this->canViewPdf($user, $outgoingLetter)) {
            abort(403, 'Anda tidak memiliki izin mengunduh PDF surat ini.');
        }

        $pdfBytes = $this->pdfService->renderOutgoingLetterPdf($outgoingLetter);
        $safeFilename = Str::slug(($outgoingLetter->letter_number ?? 'draft').'-'.$outgoingLetter->subject).'.pdf';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$safeFilename.'"',
        ]);
    }

    public function archive(Request $request, OutgoingLetter $outgoingLetter): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        if ($outgoingLetter->archive_document_id !== null) {
            return back()->with('status', 'Surat ini sudah tersimpan di Arsip Digital.');
        }

        if (! DocumentCategory::query()->exists()) {
            (new DocumentCategorySeeder)->run();
        }

        $category = DocumentCategory::query()
            ->where('name', 'like', '%Surat%')
            ->first()
            ?? DocumentCategory::query()->firstOrFail();

        $activePeriod = AcademicPeriod::query()->where('is_active', true)->first();
        $pdfBytes = $this->pdfService->renderOutgoingLetterPdf($outgoingLetter);

        $storageDir = storage_path('app/private/uploads/documents');
        File::ensureDirectoryExists($storageDir);

        $fileName = Str::slug(($outgoingLetter->letter_number ?? 'surat').'-'.$outgoingLetter->subject).'.pdf';
        $storedName = now()->format('Ymd_His').'_'.uniqid().'.pdf';
        file_put_contents($storageDir.'/'.$storedName, $pdfBytes);

        $document = Document::query()->create([
            'category_id' => $category->id,
            'uploaded_by' => $request->user()?->id,
            'academic_period_id' => $activePeriod?->id,
            'title' => $outgoingLetter->subject,
            'document_number' => $outgoingLetter->letter_number,
            'document_date' => $outgoingLetter->letter_date,
            'file_path' => 'uploads/documents/'.$storedName,
            'file_name' => $fileName,
            'mime_type' => 'application/pdf',
            'file_size' => strlen($pdfBytes),
            'description' => 'Arsip otomatis Surat Keluar untuk '.$outgoingLetter->recipient,
            'visibility' => 'restricted',
        ]);

        $outgoingLetter->update([
            'archive_document_id' => $document->id,
            'status' => 'archived',
        ]);

        $this->audit->record('create', 'archive', $document, null, [
            'source' => 'outgoing_letter',
            'outgoing_letter_id' => $outgoingLetter->id,
            'letter_number' => $outgoingLetter->letter_number,
        ]);

        return back()->with('status', 'Surat keluar berhasil diarsipkan ke Arsip Digital.');
    }

    public function destroy(Request $request, OutgoingLetter $outgoingLetter): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $label = $outgoingLetter->letter_number ?? $outgoingLetter->subject;
        $this->audit->record('delete', 'administration', $outgoingLetter, [
            'letter_number' => $outgoingLetter->letter_number,
            'subject' => $outgoingLetter->subject,
        ], null);

        $outgoingLetter->delete();

        return back()->with('status', "Surat keluar {$label} telah dihapus.");
    }

    private function canManage(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole([
            UserRole::SuperAdmin,
            UserRole::Operator,
            UserRole::HeadOfAdministration,
            UserRole::Staff,
        ]);
    }

    private function canViewPdf(?User $user, OutgoingLetter $letter): bool
    {
        if ($user === null) {
            return false;
        }

        if ($this->canManage($user) || $user->hasRole(UserRole::Headmaster)) {
            return true;
        }

        return $letter->requests()->where('requester_user_id', $user->id)->exists();
    }

    private function ensureCanManage(?User $user): void
    {
        if (! $this->canManage($user)) {
            abort(403, 'Anda tidak memiliki izin mengelola surat keluar.');
        }
    }
}
