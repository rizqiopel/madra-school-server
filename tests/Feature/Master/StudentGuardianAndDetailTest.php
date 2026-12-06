<?php

namespace Tests\Feature\Master;

use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\User;
use App\Services\NismGeneratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentGuardianAndDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_nism_generator_produces_18_digit_sequential_codes_respecting_soft_deletes(): void
    {
        SchoolProfile::current()?->update(['nsm' => '121231730001']);

        $student1 = Student::factory()->create(['tanggal_masuk' => '2024-07-15']);
        $student2 = Student::factory()->create(['tanggal_masuk' => '2024-07-16']);
        $student3 = Student::factory()->create(['tanggal_masuk' => '2024-07-17']);

        $generator = app(NismGeneratorService::class);

        $nism1 = $generator->generateForStudent($student1);
        $this->assertSame('121231730001240001', $nism1);

        // Soft-delete student1; next NISM must STILL increment to 0002 (never reuse book number!)
        $student1->delete();

        $nism2 = $generator->generateForStudent($student2);
        $nism3 = $generator->generateForStudent($student3);

        $this->assertSame('121231730001240002', $nism2);
        $this->assertSame('121231730001240003', $nism3);
    }

    public function test_student_age_is_computed_and_guardians_can_be_managed_on_detail_page(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $student = Student::factory()->create([
            'tanggal_lahir' => now()->subYears(14)->subMonths(3)->format('Y-m-d'),
            'nik' => '3504010101120001',
        ]);

        $this->assertSame(14, $student->ageYears());
        $this->assertSame('14 tahun 3 bulan', $student->ageLabel());

        $this->actingAs($admin)
            ->post(route('master.students.guardians.store', $student), [
                'full_name' => 'H. Slamat',
                'relationship' => 'Ayah',
                'phone' => '081234567890',
                'occupation' => 'Wiraswasta',
            ])
            ->assertRedirect(route('master.students.show', $student));

        $this->assertDatabaseHas('guardians', ['full_name' => 'H. Slamat']);
        $this->actingAs($admin)->get(route('master.students.show', $student))->assertOk();

        // Soft delete keeps record in DB with deleted_at set
        $this->actingAs($admin)
            ->delete(route('master.students.destroy', $student))
            ->assertRedirect(route('master.students.index'));

        $this->assertSoftDeleted('students', ['id' => $student->id]);
    }
}
