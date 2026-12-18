<?php

namespace Tests\Feature\Academic;

use App\Enums\UserRole;
use App\Models\AcademicPeriod;
use App\Models\LessonSchedule;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\AutoScheduleGeneratorService;
use App\Services\ScheduleTimeSlotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutoScheduleGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_time_slot_service_has_shorter_friday_preset_and_saves_custom_config(): void
    {
        $service = app(ScheduleTimeSlotService::class);
        $default = $service->getConfig();

        $regularLessons = $service->lessonSlotsForDay(1, $default);
        $fridayLessons = $service->lessonSlotsForDay(5, $default);

        $this->assertGreaterThan(count($fridayLessons), count($regularLessons));
        $this->assertSame([1, 2, 3, 4, 5, 6], $default['active_days']);

        $saved = $service->saveConfig([
            'active_days' => [1, 2, 3, 4, 5],
            'regular_slots' => [
                ['label' => 'Jam 1', 'type' => 'lesson', 'start_time' => '07:30', 'end_time' => '08:15'],
                ['label' => 'Istirahat', 'type' => 'break', 'start_time' => '08:15', 'end_time' => '08:30'],
                ['label' => 'Jam 2', 'type' => 'lesson', 'start_time' => '08:30', 'end_time' => '09:15'],
            ],
            'friday_slots' => [
                ['label' => 'Jam 1 Jumat', 'type' => 'lesson', 'start_time' => '07:30', 'end_time' => '08:05'],
            ],
        ]);

        $this->assertSame([1, 2, 3, 4, 5], $saved['active_days']);
        $this->assertSame(1, $saved['regular_slots'][0]['period_number']);
        $this->assertNull($saved['regular_slots'][1]['period_number']);
        $this->assertSame(2, $saved['regular_slots'][2]['period_number']);
        $this->assertCount(1, $service->lessonSlotsForDay(5));
    }

    public function test_auto_generator_respects_teacher_availability_and_produces_zero_conflicts(): void
    {
        $period = AcademicPeriod::query()->create([
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-18',
            'is_active' => true,
        ]);

        $class7A = SchoolClass::query()->create(['academic_period_id' => $period->id, 'nama' => '7A', 'tingkat' => '7']);
        $class7B = SchoolClass::query()->create(['academic_period_id' => $period->id, 'nama' => '7B', 'tingkat' => '7']);

        $mtk = Subject::query()->create(['kode' => 'MTK', 'nama' => 'Matematika', 'kelompok' => 'umum', 'kkm' => 75]);
        $fiq = Subject::query()->create(['kode' => 'FIQ', 'nama' => 'Fikih', 'kelompok' => 'pai', 'kkm' => 75]);
        $ipa = Subject::query()->create(['kode' => 'IPA', 'nama' => 'IPA', 'kelompok' => 'umum', 'kkm' => 75]);

        // Guru honorer hanya tersedia Senin (1) & Rabu (3)
        $teacherLimited = Teacher::factory()->create([
            'nama' => 'Ustadz Honorer',
            'status' => 'aktif',
            'available_days' => [1, 3],
        ]);
        $teacherFull = Teacher::factory()->create([
            'nama' => 'Ustadzah Tetap',
            'status' => 'aktif',
            'available_days' => null,
        ]);

        // Assign 12 total JP across 2 classes
        TeachingAssignment::query()->create([
            'academic_period_id' => $period->id,
            'class_id' => $class7A->id,
            'subject_id' => $mtk->id,
            'teacher_id' => $teacherLimited->id,
            'hours_per_week' => 4,
        ]);
        TeachingAssignment::query()->create([
            'academic_period_id' => $period->id,
            'class_id' => $class7B->id,
            'subject_id' => $mtk->id,
            'teacher_id' => $teacherLimited->id,
            'hours_per_week' => 4,
        ]);
        TeachingAssignment::query()->create([
            'academic_period_id' => $period->id,
            'class_id' => $class7A->id,
            'subject_id' => $fiq->id,
            'teacher_id' => $teacherFull->id,
            'hours_per_week' => 2,
        ]);
        TeachingAssignment::query()->create([
            'academic_period_id' => $period->id,
            'class_id' => $class7B->id,
            'subject_id' => $ipa->id,
            'teacher_id' => $teacherFull->id,
            'hours_per_week' => 2,
        ]);

        $result = app(AutoScheduleGeneratorService::class)->generate($period->id, true);

        $this->assertSame(12, $result['total_required_slots']);
        $this->assertSame(12, $result['placed_slots']);
        $this->assertSame([], $result['unplaced']);

        $schedules = LessonSchedule::query()->where('academic_period_id', $period->id)->get();
        $this->assertCount(12, $schedules);

        // Verify teacherLimited only scheduled on Monday (1) and Wednesday (3)
        $limitedDays = $schedules
            ->where('teacher_id', $teacherLimited->id)
            ->pluck('day_of_week')
            ->unique()
            ->values()
            ->all();
        foreach ($limitedDays as $day) {
            $this->assertContains($day, [1, 3]);
        }

        // Verify zero class conflicts and zero teacher conflicts
        foreach ($schedules as $a) {
            foreach ($schedules as $b) {
                if ($a->id === $b->id || $a->day_of_week !== $b->day_of_week) {
                    continue;
                }

                $overlaps = $a->start_time < $b->end_time && $a->end_time > $b->start_time;
                if ($overlaps) {
                    $this->assertNotSame($a->class_id, $b->class_id, 'Ditemukan bentrok kelas.');
                    $this->assertNotSame($a->teacher_id, $b->teacher_id, 'Ditemukan bentrok guru.');
                }
            }
        }
    }

    public function test_schedule_controller_endpoints_for_time_slots_generate_multi_period_and_update(): void
    {
        $operator = User::factory()->create(['role' => UserRole::Operator->value]);
        $period = AcademicPeriod::query()->create([
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-18',
            'is_active' => true,
        ]);

        $class7A = SchoolClass::query()->create(['academic_period_id' => $period->id, 'nama' => '7A', 'tingkat' => '7']);
        $subject = Subject::query()->create(['kode' => 'ARB', 'nama' => 'Bahasa Arab', 'kelompok' => 'pai', 'kkm' => 75]);
        $teacher = Teacher::factory()->create([
            'nama' => 'Ustadz Karim',
            'status' => 'aktif',
            'available_days' => [1, 2], // Hanya Senin & Selasa
        ]);

        // Reject scheduling teacher on unavailable day (Rabu = 3)
        $this->actingAs($operator)
            ->post('/academic/schedules', [
                'academic_period_id' => $period->id,
                'class_id' => $class7A->id,
                'subject_id' => $subject->id,
                'teacher_id' => $teacher->id,
                'day_of_week' => 3,
                'period_numbers' => [1, 2],
            ])
            ->assertSessionHasErrors('teacher_id');

        // Create 2 contiguous periods on Monday (1)
        $this->actingAs($operator)
            ->post('/academic/schedules', [
                'academic_period_id' => $period->id,
                'class_id' => $class7A->id,
                'subject_id' => $subject->id,
                'teacher_id' => $teacher->id,
                'day_of_week' => 1,
                'period_numbers' => [1, 2],
                'room' => 'R. 7A',
            ])
            ->assertRedirect();

        $this->assertSame(2, LessonSchedule::query()->count());

        // Update first schedule slot to Tuesday (2)
        $first = LessonSchedule::query()->firstOrFail();
        $this->actingAs($operator)
            ->put("/academic/schedules/{$first->id}", [
                'class_id' => $class7A->id,
                'subject_id' => $subject->id,
                'teacher_id' => $teacher->id,
                'day_of_week' => 2,
                'period_number' => 1,
                'start_time' => '07:30',
                'end_time' => '08:10',
                'room' => 'R. 7A Baru',
            ])
            ->assertRedirect();

        $first->refresh();
        $this->assertSame(2, $first->day_of_week);
        $this->assertSame('R. 7A Baru', $first->room);

        // Save custom time slots via endpoint
        $this->actingAs($operator)
            ->post('/academic/schedules/time-slots', [
                'active_days' => [1, 2, 3, 4, 5],
                'regular_slots' => [
                    ['label' => 'Jam ke-1', 'type' => 'lesson', 'start_time' => '07:30', 'end_time' => '08:10'],
                    ['label' => 'Jam ke-2', 'type' => 'lesson', 'start_time' => '08:10', 'end_time' => '08:50'],
                ],
                'friday_slots' => [
                    ['label' => 'Jam ke-1', 'type' => 'lesson', 'start_time' => '07:30', 'end_time' => '08:05'],
                ],
            ])
            ->assertRedirect();

        // Trigger auto-generate endpoint
        TeachingAssignment::query()->create([
            'academic_period_id' => $period->id,
            'class_id' => $class7A->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'hours_per_week' => 2,
        ]);

        $this->actingAs($operator)
            ->post('/academic/schedules/generate', [
                'academic_period_id' => $period->id,
                'clear_existing' => true,
            ])
            ->assertRedirect()
            ->assertSessionHas('generationResult');

        $this->assertSame(2, LessonSchedule::query()->count());
    }
}
