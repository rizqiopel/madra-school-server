<?php

namespace Tests\Feature\Master;

use App\Models\AcademicPeriod;
use App\Models\ClassEnrollment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolClassAndEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_class_and_enroll_students_uniquely_per_period(): void
    {
        $admin = User::factory()->admin()->create();
        $period = AcademicPeriod::factory()->active()->create();
        $teacher = Teacher::factory()->create();
        $studentA = Student::factory()->create();
        $studentB = Student::factory()->create();

        $this->actingAs($admin)
            ->post(route('master.classes.store'), [
                'academic_period_id' => $period->id,
                'nama' => 'X-IPA-1',
                'tingkat' => 'X',
                'jurusan' => 'IPA',
                'wali_kelas_id' => $teacher->id,
            ])
            ->assertRedirect(route('master.classes.index', ['academic_period_id' => $period->id]));

        $classOne = SchoolClass::query()->firstOrFail();
        $classTwo = SchoolClass::factory()->create([
            'academic_period_id' => $period->id,
            'nama' => 'X-IPA-2',
        ]);

        $this->actingAs($admin)
            ->post(route('master.classes.enrollments.store', $classOne), [
                'student_ids' => [$studentA->id, $studentB->id],
            ])
            ->assertRedirect(route('master.classes.enrollments', $classOne));

        $this->assertSame(2, ClassEnrollment::query()->where('class_id', $classOne->id)->count());

        // Attempting to enroll studentA into another class in the same period must be skipped cleanly
        $this->actingAs($admin)
            ->post(route('master.classes.enrollments.store', $classTwo), [
                'student_ids' => [$studentA->id],
            ])
            ->assertRedirect(route('master.classes.enrollments', $classTwo));

        $this->assertSame(0, ClassEnrollment::query()->where('class_id', $classTwo->id)->count());

        $enrollment = ClassEnrollment::query()->where('student_id', $studentA->id)->firstOrFail();
        $this->actingAs($admin)
            ->delete(route('master.classes.enrollments.destroy', [$classOne, $enrollment]))
            ->assertRedirect(route('master.classes.enrollments', $classOne));

        $this->assertSame(1, ClassEnrollment::query()->where('class_id', $classOne->id)->count());
    }
}
