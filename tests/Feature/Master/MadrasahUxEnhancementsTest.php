<?php

namespace Tests\Feature\Master;

use App\Enums\UserRole;
use App\Models\AcademicPeriod;
use App\Models\ClassEnrollment;
use App\Models\SchoolClass;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class MadrasahUxEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_headmaster_can_be_linked_from_teachers_and_jenjang_is_madrasah_only(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = Teacher::factory()->create(['nama' => 'Drs. H. Ahmad Kepala, M.Pd.I', 'status' => 'aktif']);

        $this->actingAs($admin)
            ->post(route('master.institution.update'), [
                'nama_sekolah' => 'MTs Nusantara',
                'npsn' => '20109999',
                'jenjang' => 'MTs',
                'status_madrasah' => 'Swasta',
                'headmaster_teacher_id' => $teacher->id,
                'timezone' => 'Asia/Jakarta',
            ])
            ->assertRedirect(route('master.institution.edit'));

        $school = SchoolProfile::current();
        $this->assertSame($teacher->id, $school?->headmaster_teacher_id);
        $this->assertSame('Drs. H. Ahmad Kepala, M.Pd.I', $school?->nama_kepala_madrasah);

        // Non-madrasah jenjang should be rejected
        $this->actingAs($admin)
            ->post(route('master.institution.update'), [
                'nama_sekolah' => 'MTs Nusantara',
                'npsn' => '20109999',
                'jenjang' => 'SMA',
                'status_madrasah' => 'Swasta',
                'timezone' => 'Asia/Jakarta',
            ])
            ->assertSessionHasErrors('jenjang');
    }

    public function test_user_management_can_link_account_to_teacher(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = Teacher::factory()->create(['nama' => 'Ustadzah Fatimah', 'user_id' => null]);

        $this->actingAs($admin)
            ->post(route('system.users.store'), [
                'name' => 'Ustadzah Fatimah',
                'username' => 'fatimah.guru',
                'password' => 'rahasia123',
                'roles' => [UserRole::Teacher->value],
                'is_active' => true,
                'teacher_id' => $teacher->id,
            ])
            ->assertRedirect(route('system.users.index'));

        $user = User::query()->where('username', 'fatimah.guru')->firstOrFail();
        $this->assertSame($user->id, $teacher->fresh()->user_id);
    }

    public function test_subjects_excel_template_export_and_import_work(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('master.excel.template', 'subjects'))
            ->assertOk();

        $tempPath = storage_path('framework/testing/import-subjects-'.uniqid().'.xlsx');
        File::ensureDirectoryExists(dirname($tempPath));

        $writer = new Writer;
        $writer->openToFile($tempPath);
        $writer->addRow(Row::fromValues(['kode', 'nama', 'kelompok', 'kkm']));
        $writer->addRow(Row::fromValues(['FIQ', 'Fikih', 'PAI', '75']));
        $writer->addRow(Row::fromValues(['SKI', 'Sejarah Kebudayaan Islam', 'PAI', '78']));
        $writer->close();

        $upload = new UploadedFile($tempPath, 'mapel.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $preview = $this->actingAs($admin)
            ->postJson(route('master.excel.preview', 'subjects'), ['file' => $upload])
            ->assertOk()
            ->assertJsonPath('valid_count', 2)
            ->assertJsonPath('error_count', 0);

        $this->actingAs($admin)
            ->post(route('master.excel.commit', 'subjects'), [
                'rows' => $preview->json('valid_rows'),
            ])
            ->assertRedirect(route('master.subjects.index'));

        $this->assertSame(2, Subject::query()->count());
        $this->assertDatabaseHas('subjects', ['kode' => 'FIQ', 'nama' => 'Fikih', 'kkm' => 75]);

        $this->actingAs($admin)
            ->get(route('master.excel.export', 'subjects'))
            ->assertOk();

        File::delete($tempPath);
    }

    public function test_student_bulk_graduation_and_teacher_pensiun_mutasi_statuses(): void
    {
        $admin = User::factory()->admin()->create();
        $period = AcademicPeriod::factory()->create(['is_active' => true]);
        $class = SchoolClass::factory()->create([
            'academic_period_id' => $period->id,
            'nama' => 'Kelas 9A',
            'tingkat' => 'Kelas 9',
        ]);

        $studentUser = User::factory()->create(['is_active' => true, 'role' => UserRole::Siswa]);
        $student = Student::factory()->create(['status' => 'aktif', 'user_id' => $studentUser->id]);
        ClassEnrollment::query()->create([
            'student_id' => $student->id,
            'class_id' => $class->id,
            'academic_period_id' => $period->id,
        ]);

        $this->actingAs($admin)
            ->post(route('master.students.bulk-graduate'), [
                'class_id' => $class->id,
                'tanggal_keluar' => '2026-06-15',
                'keterangan_keluar' => 'Lulus TA 2025/2026',
            ])
            ->assertRedirect(route('master.students.index'));

        $student->refresh();
        $this->assertSame('lulus', $student->status);
        $this->assertSame('2026-06-15', $student->tanggal_keluar?->format('Y-m-d'));
        $this->assertFalse($studentUser->fresh()->is_active);

        // Teacher pensiun deactivates user account and records exit details
        $teacherUser = User::factory()->create(['is_active' => true, 'role' => UserRole::Teacher]);
        $teacher = Teacher::factory()->create([
            'nama' => 'Guru Senior',
            'status' => 'aktif',
            'user_id' => $teacherUser->id,
        ]);

        $this->actingAs($admin)
            ->put(route('master.teachers.update', $teacher), [
                'nama' => 'Guru Senior',
                'kategori_gtk' => 'guru',
                'status' => 'pensiun',
                'tanggal_keluar' => '2026-07-01',
                'keterangan_keluar' => 'Purna tugas',
            ])
            ->assertRedirect(route('master.teachers.index'));

        $teacher->refresh();
        $this->assertSame('pensiun', $teacher->status);
        $this->assertSame('2026-07-01', $teacher->tanggal_keluar?->format('Y-m-d'));
        $this->assertFalse($teacherUser->fresh()->is_active);
    }

    public function test_seed_default_madrasah_subjects_follows_kma_jenjang_without_duplicates(): void
    {
        $admin = User::factory()->admin()->create();
        SchoolProfile::current()?->update(['jenjang' => 'MTs']);

        $this->actingAs($admin)
            ->post(route('master.subjects.seed-defaults'))
            ->assertRedirect(route('master.subjects.index'));

        $this->assertSame(15, Subject::query()->count());
        $this->assertDatabaseHas('subjects', ['kode' => 'QH', 'kelompok' => 'PAI & Bahasa Arab']);
        $this->assertDatabaseHas('subjects', ['kode' => 'P5RA', 'kelompok' => 'Kokurikuler (P5RA)']);

        // Calling again should not duplicate
        $this->actingAs($admin)
            ->post(route('master.subjects.seed-defaults'))
            ->assertRedirect(route('master.subjects.index'));

        $this->assertSame(15, Subject::query()->count());
    }
}
