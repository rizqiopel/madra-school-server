<?php

namespace App\Services;

use App\Models\AcademicPeriod;
use App\Models\EmployeeLeave;
use App\Models\TeacherAttendance;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class EmployeeLeaveService
{
    public function approveAndSyncAttendance(EmployeeLeave $leave, User $reviewer, ?string $reviewNote = null): EmployeeLeave
    {
        return DB::transaction(function () use ($leave, $reviewer, $reviewNote): EmployeeLeave {
            $leave->update([
                'status' => 'approved',
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => Carbon::now(),
                'review_note' => $reviewNote,
            ]);

            $attendanceStatus = match ($leave->type) {
                'sakit' => 'sakit',
                'dinas_luar' => 'dinas_luar',
                default => 'izin',
            };

            $activePeriod = AcademicPeriod::active();
            $cursor = $leave->start_date->copy();
            $end = $leave->end_date->copy();

            while ($cursor->lessThanOrEqualTo($end)) {
                // Skip Sunday (0)
                if ((int) $cursor->format('w') !== 0) {
                    $dateStr = $cursor->toDateString();
                    $existing = TeacherAttendance::query()
                        ->where('teacher_id', $leave->teacher_id)
                        ->whereDate('date', $dateStr)
                        ->first();

                    $note = 'Cuti/Izin disetujui: '.$leave->type.' — '.$leave->reason;

                    if ($existing !== null) {
                        $existing->update([
                            'status' => $attendanceStatus,
                            'note' => substr($note, 0, 250),
                            'recorded_by' => $reviewer->id,
                        ]);
                    } else {
                        TeacherAttendance::query()->create([
                            'teacher_id' => $leave->teacher_id,
                            'academic_period_id' => $activePeriod?->id,
                            'date' => $dateStr,
                            'status' => $attendanceStatus,
                            'method' => 'manual',
                            'note' => substr($note, 0, 250),
                            'recorded_by' => $reviewer->id,
                        ]);
                    }
                }

                $cursor = $cursor->addDay();
            }

            return $leave->refresh();
        });
    }
}
