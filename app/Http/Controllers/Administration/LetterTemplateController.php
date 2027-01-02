<?php

namespace App\Http\Controllers\Administration;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\LetterClassification;
use App\Models\LetterTemplate;
use App\Models\SchoolProfile;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AuditService;
use App\Services\LetterheadService;
use App\Services\LetterNumberingService;
use App\Services\LetterTemplateService;
use Database\Seeders\LetterDefaultsSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LetterTemplateController extends Controller
{
    public function __construct(
        private readonly LetterNumberingService $numbering,
        private readonly LetterheadService $letterhead,
        private readonly LetterTemplateService $templateService,
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        if (! LetterClassification::query()->exists()) {
            (new LetterDefaultsSeeder)->run();
        }

        $school = SchoolProfile::current();

        return Inertia::render('administration/templates/index', [
            'classifications' => LetterClassification::query()
                ->orderBy('code')
                ->get(['id', 'code', 'name', 'description', 'is_active']),
            'templates' => LetterTemplate::query()
                ->with('classification:id,code,name')
                ->orderBy('name')
                ->get()
                ->map(fn (LetterTemplate $t): array => [
                    'id' => $t->id,
                    'code' => $t->code,
                    'name' => $t->name,
                    'category' => $t->category,
                    'classification_id' => $t->classification_id,
                    'classification_code' => $t->classification->code ?? null,
                    'subject_template' => $t->subject_template,
                    'body_template' => $t->body_template,
                    'variables_json' => $t->variables_json ?? [],
                    'is_service_available' => $t->is_service_available,
                    'target_role' => $t->target_role,
                    'is_active' => $t->is_active,
                ]),
            'numberingSettings' => [
                'format' => $this->numbering->numberFormat(),
                'institution_code' => $this->numbering->institutionCode(),
                'position_code' => $this->numbering->positionCode(),
                'document_type_code' => $this->numbering->documentTypeCode(),
                'standard' => $this->numbering->letterStandard(),
                'paper_size' => $this->numbering->paperSize(),
                'sequence_padding' => $this->numbering->sequencePadding(),
                'sequence_start' => $this->numbering->sequenceStart(),
                'reset_mode' => $this->numbering->resetMode(),
                'default_nature' => $this->numbering->defaultNatureCode(),
                'academic_year' => $this->numbering->activeAcademicYearSlug(),
                'preview' => $this->numbering->formatOutgoingNumber(
                    sequence: $this->numbering->sequenceStart(),
                    date: now(),
                    classificationCode: 'PP.00',
                ),
            ],
            'numberingPresets' => $this->numbering->presets(),
            'natureOptions' => $this->numbering->natureOptions(),
            'letterhead' => $this->letterhead->getConfig($school),
            'letterheadPresets' => [
                'negeri' => $this->letterhead->buildDefaultPreset($school, 'negeri'),
                'swasta' => $this->letterhead->buildDefaultPreset($school, 'swasta'),
            ],
            'schoolStatus' => $school->status_madrasah ?? 'swasta',
            'placeholders' => $this->templateService->availablePlaceholders(),
            'canManage' => $this->canManage($request->user()),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function storeClassification(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:letter_classifications,code'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ]);

        $record = LetterClassification::query()->create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        $this->audit->record('create', 'administration', $record, null, $record->only(['code', 'name']));

        return back()->with('status', "Klasifikasi {$record->code} berhasil ditambahkan.");
    }

    public function updateClassification(Request $request, LetterClassification $classification): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:letter_classifications,code,'.$classification->id],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ]);

        $classification->update([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return back()->with('status', "Klasifikasi {$classification->code} berhasil diperbarui.");
    }

    public function destroyClassification(Request $request, LetterClassification $classification): RedirectResponse
    {
        $this->ensureCanManage($request->user());
        $code = $classification->code;
        $classification->delete();

        return back()->with('status', "Klasifikasi {$code} dihapus.");
    }

    public function updateNumbering(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'format' => ['required', 'string', 'max:120'],
            'institution_code' => ['required', 'string', 'max:40'],
            'position_code' => ['nullable', 'string', 'max:40'],
            'document_type_code' => ['nullable', 'string', 'max:20'],
            'standard' => ['nullable', 'in:pma_2026,klasik'],
            'paper_size' => ['nullable', 'in:A4,F4'],
            'sequence_padding' => ['required', 'integer', 'min:1', 'max:6'],
            'sequence_start' => ['nullable', 'integer', 'min:1', 'max:99999'],
            'reset_mode' => ['nullable', 'in:yearly,never'],
            'default_nature' => ['nullable', 'in:B,P,S,R'],
        ]);

        $sequenceStart = isset($validated['sequence_start']) && is_numeric($validated['sequence_start'])
            ? (int) $validated['sequence_start']
            : $this->numbering->sequenceStart();
        $resetMode = is_string($validated['reset_mode'] ?? null)
            ? $validated['reset_mode']
            : $this->numbering->resetMode();
        $defaultNature = is_string($validated['default_nature'] ?? null)
            ? $validated['default_nature']
            : $this->numbering->defaultNatureCode();
        $positionCode = is_string($validated['position_code'] ?? null) && trim($validated['position_code']) !== ''
            ? trim($validated['position_code'])
            : trim($validated['institution_code']);
        $docTypeCode = is_string($validated['document_type_code'] ?? null) && trim($validated['document_type_code']) !== ''
            ? strtoupper(trim($validated['document_type_code']))
            : $this->numbering->documentTypeCode();
        $standard = is_string($validated['standard'] ?? null)
            ? $validated['standard']
            : $this->numbering->letterStandard();
        $paperSize = is_string($validated['paper_size'] ?? null)
            ? $validated['paper_size']
            : $this->numbering->paperSize();

        SystemSetting::setValue('letter_number_format', trim($validated['format']));
        SystemSetting::setValue('letter_institution_code', trim($validated['institution_code']));
        SystemSetting::setValue('letter_position_code', $positionCode);
        SystemSetting::setValue('letter_document_type_code', $docTypeCode);
        SystemSetting::setValue('letter_standard', $standard);
        SystemSetting::setValue('letter_paper_size', $paperSize);
        SystemSetting::setValue('letter_sequence_padding', (string) $validated['sequence_padding']);
        SystemSetting::setValue('letter_sequence_start', (string) $sequenceStart);
        SystemSetting::setValue('letter_sequence_reset', $resetMode);
        SystemSetting::setValue('letter_default_nature', $defaultNature);

        $this->audit->record('update', 'administration', null, null, [
            'format' => trim($validated['format']),
            'institution_code' => trim($validated['institution_code']),
            'position_code' => $positionCode,
            'standard' => $standard,
            'paper_size' => $paperSize,
            'sequence_padding' => (int) $validated['sequence_padding'],
            'sequence_start' => $sequenceStart,
            'reset_mode' => $resetMode,
            'default_nature' => $defaultNature,
        ]);

        return back()->with('status', 'Format penomoran surat otomatis berhasil disimpan.');
    }

    public function updateLetterhead(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'mode' => ['required', 'in:text,image'],
            'preset' => ['required', 'in:negeri,swasta'],
            'line1' => ['nullable', 'string', 'max:180'],
            'line2' => ['nullable', 'string', 'max:180'],
            'institution_name' => ['nullable', 'string', 'max:180'],
            'line3' => ['nullable', 'string', 'max:220'],
            'show_identity_line' => ['boolean'],
            'identity_line' => ['nullable', 'string', 'max:220'],
            'address_line' => ['nullable', 'string', 'max:350'],
            'logo_layout' => ['required', 'in:left,both,none'],
            'remove_left_logo' => ['boolean'],
            'remove_right_logo' => ['boolean'],
            'remove_banner_image' => ['boolean'],
            'left_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'right_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'banner_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ]);

        $this->letterhead->saveConfig(
            payload: $validated,
            leftLogo: $request->file('left_logo'),
            rightLogo: $request->file('right_logo'),
            bannerImage: $request->file('banner_image'),
        );

        $this->audit->record('update', 'administration', null, null, [
            'letterhead_mode' => $validated['mode'],
            'letterhead_preset' => $validated['preset'],
            'logo_layout' => $validated['logo_layout'],
        ]);

        return back()->with('status', 'Pengaturan kop surat madrasah berhasil disimpan.');
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:letter_templates,code'],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:50'],
            'classification_id' => ['nullable', 'integer', 'exists:letter_classifications,id'],
            'subject_template' => ['required', 'string', 'max:255'],
            'body_template' => ['required', 'string'],
            'is_service_available' => ['boolean'],
            'target_role' => ['required', 'in:all,siswa,staff'],
            'is_active' => ['boolean'],
        ]);

        $template = LetterTemplate::query()->create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'category' => $validated['category'],
            'classification_id' => $validated['classification_id'] ?? null,
            'subject_template' => trim($validated['subject_template']),
            'body_template' => $this->templateService->sanitizeHtml($validated['body_template']),
            'variables_json' => $this->extractVariables($validated['body_template']),
            'is_service_available' => $validated['is_service_available'] ?? false,
            'target_role' => $validated['target_role'],
            'is_active' => $validated['is_active'] ?? true,
        ]);

        $this->audit->record('create', 'administration', $template, null, $template->only(['code', 'name']));

        return back()->with('status', "Template surat {$template->name} berhasil ditambahkan.");
    }

    public function updateTemplate(Request $request, LetterTemplate $template): RedirectResponse
    {
        $this->ensureCanManage($request->user());

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:letter_templates,code,'.$template->id],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:50'],
            'classification_id' => ['nullable', 'integer', 'exists:letter_classifications,id'],
            'subject_template' => ['required', 'string', 'max:255'],
            'body_template' => ['required', 'string'],
            'is_service_available' => ['boolean'],
            'target_role' => ['required', 'in:all,siswa,staff'],
            'is_active' => ['boolean'],
        ]);

        $template->update([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'category' => $validated['category'],
            'classification_id' => $validated['classification_id'] ?? null,
            'subject_template' => trim($validated['subject_template']),
            'body_template' => $this->templateService->sanitizeHtml($validated['body_template']),
            'variables_json' => $this->extractVariables($validated['body_template']),
            'is_service_available' => $validated['is_service_available'] ?? false,
            'target_role' => $validated['target_role'],
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return back()->with('status', "Template surat {$template->name} berhasil diperbarui.");
    }

    public function destroyTemplate(Request $request, LetterTemplate $template): RedirectResponse
    {
        $this->ensureCanManage($request->user());
        $name = $template->name;
        $template->delete();

        return back()->with('status', "Template surat {$name} telah dihapus.");
    }

    public function seedDefaults(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request->user());
        (new LetterDefaultsSeeder)->run();

        return back()->with('status', 'Preset klasifikasi Kemenag & template surat madrasah berhasil dimuat.');
    }

    /**
     * @return list<string>
     */
    private function extractVariables(string $body): array
    {
        preg_match_all('/\{\{([a-z0-9_]+)\}\}/i', $body, $matches);

        return array_values(array_unique($matches[1]));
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

    private function ensureCanManage(?User $user): void
    {
        if (! $this->canManage($user)) {
            abort(403, 'Anda tidak memiliki izin mengelola template & pengaturan persuratan.');
        }
    }
}
