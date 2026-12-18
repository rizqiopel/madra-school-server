<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Models\AcademicPeriod;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class TeachingAssignmentBulkAndExcelTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_multi_class_and_class_matrix_and_copy_period(): void
    {
        $operator = User::factory()->create(['role' => UserRole::Operator->value]);

        $period1 = AcademicPeriod::query()->create([
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-18',
            'is_active' => true,
        ]);

        $period2 = AcademicPeriod::query()->create([
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Genap',
            'tanggal_mulai' => '2027-01-04',
            'tanggal_selesai' => '2027-06-18',
            'is_active' => false,
        ]);

        $class7A = SchoolClass::query()->create([
            'academic_period_id' => $period1->id,
            'nama' => '7A',
            'tingkat' => '7',
        ]);
        $class7B = SchoolClass::query()->create([
            'academic_period_id' => $period1->id,
            'nama' => '7B',
            'tingkat' => '7',
        ]);
        $class7APeriod2 = SchoolClass::query()->create([
            'academic_period_id' => $period2->id,
            'nama' => '7A',
            'tingkat' => '7',
        ]);

        $mtk = Subject::query()->create(['kode' => 'MTK', 'nama' => 'Matematika', 'kelompok' => 'umum', 'kkm' => 75]);
        $fiq = Subject::query()->create(['kode' => 'FIQ', 'nama' => 'Fikih', 'kelompok' => 'pai', 'kkm' => 75]);

        $teacher1 = Teacher::factory()->create(['nama' => 'Ustadz Budi', 'status' => 'aktif']);
        $teacher2 = Teacher::factory()->create(['nama' => 'Ustadzah Aminah', 'status' => 'aktif']);

        // 1. Bulk multi-kelas
        $this->actingAs($operator)
            ->post('/academic/teaching-assignments/bulk', [
                'academic_period_id' => $period1->id,
                'class_ids' => [$class7A->id, $class7B->id],
                'subject_id' => $mtk->id,
                'teacher_id' => $teacher1->id,
                'hours_per_week' => 4,
            ])
            ->assertRedirect();

        $this->assertSame(2, TeachingAssignment::query()->where('academic_period_id', $period1->id)->count());

        // 2. Class matrix batch
        $this->actingAs($operator)
            ->post('/academic/teaching-assignments/class-matrix', [
                'academic_period_id' => $period1->id,
                'class_id' => $class7A->id,
                'items' => [
                    ['subject_id' => $mtk->id, 'teacher_id' => $teacher1->id, 'hours_per_week' => 5],
                    ['subject_id' => $fiq->id, 'teacher_id' => $teacher2->id, 'hours_per_week' => 2],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(3, TeachingAssignment::query()->where('academic_period_id', $period1->id)->count());
        $this->assertSame(
            5,
            TeachingAssignment::query()
                ->where('academic_period_id', $period1->id)
                ->where('class_id', $class7A->id)
                ->where('subject_id', $mtk->id)
                ->value('hours_per_week'),
        );

        // 3. Copy period (7A matched, 7B unmatched in period2)
        $this->actingAs($operator)
            ->post('/academic/teaching-assignments/copy-period', [
                'source_period_id' => $period1->id,
                'target_period_id' => $period2->id,
            ])
            ->assertRedirect();

        $this->assertSame(
            2,
            TeachingAssignment::query()
                ->where('academic_period_id', $period2->id)
                ->where('class_id', $class7APeriod2->id)
                ->count(),
        );
    }

    public function test_teacher_availability_and_excel_preview_commit(): void
    {
        $operator = User::factory()->create(['role' => UserRole::Operator->value]);

        $period = AcademicPeriod::query()->create([
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-18',
            'is_active' => true,
        ]);

        $class8A = SchoolClass::query()->create([
            'academic_period_id' => $period->id,
            'nama' => '8A',
            'tingkat' => '8',
        ]);
        $ipa = Subject::query()->create(['kode' => 'IPA', 'nama' => 'IPA Terpadu', 'kelompok' => 'umum', 'kkm' => 75]);
        $teacher = Teacher::factory()->create(['nama' => 'Pak Hasan', 'nip' => '198801012015011001', 'status' => 'aktif']);

        // Update teacher availability (Senin, Rabu, Jumat)
        $this->actingAs($operator)
            ->put("/academic/teaching-assignments/teacher-availability/{$teacher->id}", [
                'available_days' => [1, 3, 5],
            ])
            ->assertRedirect();

        $teacher->refresh();
        $this->assertSame([1, 3, 5], $teacher->normalizedAvailableDays());
        $this->assertTrue($teacher->isAvailableOnDay(1));
        $this->assertFalse($teacher->isAvailableOnDay(2));

        // Download template & export
        $this->actingAs($operator)
            ->get("/academic/teaching-assignments/excel/template?period_id={$period->id}")
            ->assertOk();

        // Create temporary xlsx with 1 valid row and 1 invalid row
        $tempPath = tempnam(sys_get_temp_dir(), 'ta_xlsx_').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($tempPath);
        $writer->addRow(Row::fromValues(['kelas', 'kode_mapel', 'nama_mapel', 'nip_guru', 'nama_guru', 'jtm', 'catatan']));
        $writer->addRow(Row::fromValues(['8A', 'IPA', 'IPA Terpadu', '198801012015011001', 'Pak Hasan', '4', 'Lab IPA']));
        $writer->addRow(Row::fromValues(['9Z', 'IPA', 'IPA Terpadu', '', 'Pak Hasan', '4', 'Kelas tidak ada']));
        $writer->close();

        try {
            $upload = new UploadedFile(
                $tempPath,
                'tugas-mengajar.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true,
            );

            $previewResponse = $this->actingAs($operator)
                ->postJson('/academic/teaching-assignments/excel/preview', [
                    'period_id' => $period->id,
                    'file' => $upload,
                ])
                ->assertOk()
                ->assertJsonPath('total', 2)
                ->assertJsonPath('valid_count', 1)
                ->assertJsonPath('error_count', 1);

            $validRows = $previewResponse->json('valid_rows');

            $this->actingAs($operator)
                ->postJson('/academic/teaching-assignments/excel/commit', [
                    'period_id' => $period->id,
                    'rows' => $validRows,
                ])
                ->assertOk()
                ->assertJsonPath('created', 1)
                ->assertJsonPath('updated', 0);

            $this->assertDatabaseHas('teaching_assignments', [
                'academic_period_id' => $period->id,
                'class_id' => $class8A->id,
                'subject_id' => $ipa->id,
                'teacher_id' => $teacher->id,
                'hours_per_week' => 4,
            ]);

            $this->actingAs($operator)
                ->get("/academic/teaching-assignments/excel/export?period_id={$period->id}")
                ->assertOk();
        } finally {
            @unlink($tempPath);
        }
    }
}
