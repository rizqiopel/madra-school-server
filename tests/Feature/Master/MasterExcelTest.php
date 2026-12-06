<?php

namespace Tests\Feature\Master;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class MasterExcelTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_download_excel_template_and_export(): void
    {
        $admin = User::factory()->admin()->create();
        Student::factory()->create(['nisn' => '0099887766', 'nama' => 'Siswa Ekspor']);

        $this->actingAs($admin)
            ->get(route('master.excel.template', 'students'))
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=template-students.xlsx');

        $this->actingAs($admin)
            ->get(route('master.excel.export', 'students'))
            ->assertOk();
    }

    public function test_excel_preview_detects_row_errors_and_commit_imports_valid_rows(): void
    {
        $admin = User::factory()->admin()->create();
        Student::factory()->create(['nisn' => '0011111111', 'nama' => 'Sudah Ada']);

        $tempPath = storage_path('framework/testing/import-students-'.uniqid().'.xlsx');
        File::ensureDirectoryExists(dirname($tempPath));

        $writer = new Writer;
        $writer->openToFile($tempPath);
        $writer->addRow(Row::fromValues(['nisn', 'nis', 'nama', 'jenis_kelamin', 'status']));
        $writer->addRow(Row::fromValues(['0022222222', '2026001', 'Siti Aminah', 'P', 'aktif']));
        $writer->addRow(Row::fromValues(['0011111111', '2026002', 'Duplikat DB', 'L', 'aktif']));
        $writer->addRow(Row::fromValues(['0033333333', '2026003', '', 'X', 'aktif']));
        $writer->close();

        $upload = new UploadedFile($tempPath, 'students.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $previewResponse = $this->actingAs($admin)
            ->postJson(route('master.excel.preview', 'students'), [
                'file' => $upload,
            ])
            ->assertOk()
            ->assertJsonPath('total', 3)
            ->assertJsonPath('valid_count', 1)
            ->assertJsonPath('error_count', 2);

        $validRows = $previewResponse->json('valid_rows');

        $this->actingAs($admin)
            ->post(route('master.excel.commit', 'students'), [
                'rows' => $validRows,
            ])
            ->assertRedirect(route('master.students.index'));

        $this->assertDatabaseHas('students', [
            'nisn' => '0022222222',
            'nama' => 'Siti Aminah',
            'jenis_kelamin' => 'P',
        ]);

        File::delete($tempPath);
    }
}
