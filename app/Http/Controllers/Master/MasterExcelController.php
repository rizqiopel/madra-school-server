<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Services\ExcelMasterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MasterExcelController extends Controller
{
    public function __construct(
        private readonly ExcelMasterService $excelService,
    ) {}

    public function template(string $type): BinaryFileResponse
    {
        $this->ensureValidType($type);
        $path = $this->excelService->buildTemplate($type);

        return response()
            ->download($path, "template-{$type}.xlsx")
            ->deleteFileAfterSend(true);
    }

    public function export(string $type): BinaryFileResponse
    {
        $this->ensureValidType($type);
        $path = $this->excelService->export($type);

        return response()
            ->download($path, "data-{$type}-".now()->format('Ymd').'.xlsx')
            ->deleteFileAfterSend(true);
    }

    public function preview(Request $request, string $type): JsonResponse
    {
        $this->ensureValidType($type);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:5120'],
        ], [
            'file.required' => 'Pilih file Excel (.xlsx) terlebih dahulu.',
            'file.mimes' => 'Format file harus .xlsx.',
        ]);

        $uploadedFile = $request->file('file');
        $result = $this->excelService->previewImport($type, $uploadedFile->getRealPath());

        return response()->json($result);
    }

    public function commit(Request $request, string $type): RedirectResponse
    {
        $this->ensureValidType($type);

        $validated = $request->validate([
            'rows' => ['required', 'array', 'min:1'],
            'rows.*' => ['array'],
        ]);

        $summary = $this->excelService->commitImportWithSummary($type, $validated['rows']);
        $targetRoute = match ($type) {
            ExcelMasterService::TYPE_TEACHERS => 'master.teachers.index',
            ExcelMasterService::TYPE_SUBJECTS => 'master.subjects.index',
            default => 'master.students.index',
        };

        $parts = ["Berhasil mengimpor {$summary['inserted']} data dari Excel"];
        if ($summary['classes_created'] > 0) {
            $parts[] = "{$summary['classes_created']} rombel baru dibuat";
        }
        if ($summary['enrolled'] > 0) {
            $parts[] = "{$summary['enrolled']} siswa masuk rombel aktif";
        }
        if ($summary['guardians_linked'] > 0) {
            $parts[] = "{$summary['guardians_linked']} data orang tua/wali ditautkan";
        }

        return redirect()
            ->route($targetRoute)
            ->with('status', implode(', ', $parts).'.');
    }

    protected function ensureValidType(string $type): void
    {
        if (! in_array($type, [ExcelMasterService::TYPE_TEACHERS, ExcelMasterService::TYPE_STUDENTS, ExcelMasterService::TYPE_SUBJECTS], true)) {
            abort(404);
        }
    }
}
