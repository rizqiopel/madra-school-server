<?php

namespace App\Services;

use App\Models\LessonSchedule;
use App\Models\Teacher;

class ScheduleService
{
    /**
     * @var array<int, string>
     */
    public const DAY_NAMES = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    /**
     * @return list<array{value: int, label: string}>
     */
    public function dayOptions(): array
    {
        $options = [];
        foreach (self::DAY_NAMES as $value => $label) {
            $options[] = ['value' => $value, 'label' => $label];
        }

        return $options;
    }

    public function dayLabel(int $dayOfWeek): string
    {
        return self::DAY_NAMES[$dayOfWeek] ?? 'Hari '.$dayOfWeek;
    }

    public function findConflict(
        int $academicPeriodId,
        int $classId,
        int $teacherId,
        int $dayOfWeek,
        string $startTime,
        string $endTime,
        ?int $ignoreScheduleId = null,
    ): ?string {
        $baseQuery = LessonSchedule::query()
            ->where('academic_period_id', $academicPeriodId)
            ->where('day_of_week', $dayOfWeek)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->when($ignoreScheduleId !== null, fn ($q) => $q->where('id', '!=', $ignoreScheduleId));

        $classConflict = (clone $baseQuery)
            ->where('class_id', $classId)
            ->with(['schoolClass:id,nama', 'subject:id,nama'])
            ->first();

        if ($classConflict !== null) {
            $day = $this->dayLabel($dayOfWeek);
            $className = $classConflict->schoolClass->nama ?? 'Kelas';
            $subjectName = $classConflict->subject->nama ?? 'Mapel';

            return "Jadwal bentrok untuk kelas {$className} pada hari {$day} ({$classConflict->start_time}–{$classConflict->end_time}, {$subjectName}).";
        }

        $teacherConflict = (clone $baseQuery)
            ->where('teacher_id', $teacherId)
            ->with(['teacher:id,nama', 'schoolClass:id,nama'])
            ->first();

        if ($teacherConflict !== null) {
            $day = $this->dayLabel($dayOfWeek);
            $teacherName = $teacherConflict->teacher->nama ?? 'Guru';
            $className = $teacherConflict->schoolClass->nama ?? 'Kelas lain';

            return "Guru {$teacherName} sudah terjadwal mengajar di {$className} pada hari {$day} ({$teacherConflict->start_time}–{$teacherConflict->end_time}).";
        }

        return null;
    }

    public function checkTeacherAvailability(int $teacherId, int $dayOfWeek): ?string
    {
        $teacher = Teacher::query()->find($teacherId, ['id', 'nama', 'available_days']);
        if ($teacher === null) {
            return null;
        }

        if (! $teacher->isAvailableOnDay($dayOfWeek)) {
            $day = $this->dayLabel($dayOfWeek);

            return "Guru {$teacher->nama} tidak tersedia untuk mengajar pada hari {$day} sesuai pengaturan ketersediaan guru.";
        }

        return null;
    }
}
