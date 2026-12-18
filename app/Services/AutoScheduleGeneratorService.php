<?php

namespace App\Services;

use App\Models\LessonSchedule;
use App\Models\TeachingAssignment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @phpstan-import-type ScheduleSlot from ScheduleTimeSlotService
 */
class AutoScheduleGeneratorService
{
    public function __construct(
        private readonly ScheduleTimeSlotService $timeSlotService,
    ) {}

    /**
     * @return array{
     *     placed_slots: int,
     *     total_required_slots: int,
     *     unplaced: list<array{
     *         class_name: string,
     *         subject_name: string,
     *         teacher_name: string,
     *         remaining_jp: int,
     *         reason: string
     *     }>
     * }
     */
    public function generate(int $academicPeriodId, bool $clearExisting = false): array
    {
        $config = $this->timeSlotService->getConfig();
        $activeDays = $config['active_days'];

        // Build contiguous lesson segments per active day (never crossing breaks/ceremonies)
        /** @var array<int, list<list<ScheduleSlot>>> $segmentsByDay */
        $segmentsByDay = [];
        foreach ($activeDays as $day) {
            $segmentsByDay[$day] = $this->extractContiguousLessonSegments(
                $this->timeSlotService->slotsForDay($day, $config),
            );
        }

        $assignments = TeachingAssignment::query()
            ->where('academic_period_id', $academicPeriodId)
            ->with([
                'schoolClass:id,nama',
                'subject:id,kode,nama',
                'teacher:id,nama,available_days',
            ])
            ->get();

        // Occupancy maps: [day][entityId] => list<array{start: string, end: string}>
        /** @var array<int, array<int, list<array{start: string, end: string}>>> $classBusy */
        $classBusy = [];
        /** @var array<int, array<int, list<array{start: string, end: string}>>> $teacherBusy */
        $teacherBusy = [];
        // Count how many slots class/teacher already has on a given day (for load balancing)
        /** @var array<int, array<int, int>> $classDayLoad */
        $classDayLoad = [];
        /** @var array<int, array<int, int>> $teacherDayLoad */
        $teacherDayLoad = [];
        // Track whether (classId:subjectId) is already placed on a given day
        /** @var array<int, array<string, int>> $classSubjectDayCount */
        $classSubjectDayCount = [];
        // Count already-scheduled JP per assignment key "classId:subjectId"
        /** @var array<string, int> $existingJpByPair */
        $existingJpByPair = [];

        if (! $clearExisting) {
            $existingSchedules = LessonSchedule::query()
                ->where('academic_period_id', $academicPeriodId)
                ->get();

            foreach ($existingSchedules as $row) {
                $day = (int) $row->day_of_week;
                $classId = (int) $row->class_id;
                $teacherId = (int) $row->teacher_id;
                $subjectId = (int) $row->subject_id;
                $pairKey = "{$classId}:{$subjectId}";

                $classBusy[$day][$classId][] = ['start' => $row->start_time, 'end' => $row->end_time];
                $teacherBusy[$day][$teacherId][] = ['start' => $row->start_time, 'end' => $row->end_time];
                $classDayLoad[$day][$classId] = ($classDayLoad[$day][$classId] ?? 0) + 1;
                $teacherDayLoad[$day][$teacherId] = ($teacherDayLoad[$day][$teacherId] ?? 0) + 1;
                $classSubjectDayCount[$day][$pairKey] = ($classSubjectDayCount[$day][$pairKey] ?? 0) + 1;
                $existingJpByPair[$pairKey] = ($existingJpByPair[$pairKey] ?? 0) + 1;
            }
        }

        // Compute total teacher load for MRV ordering
        /** @var array<int, int> $teacherTotalRemaining */
        $teacherTotalRemaining = [];
        /** @var list<array{
         *     assignment: TeachingAssignment,
         *     remaining: int,
         *     allowed_days: list<int>
         * }> $workItems */
        $workItems = [];
        $totalRequired = 0;

        foreach ($assignments as $ta) {
            $pairKey = "{$ta->class_id}:{$ta->subject_id}";
            $already = $existingJpByPair[$pairKey] ?? 0;
            $remaining = max(0, $ta->hours_per_week - $already);

            if ($remaining === 0) {
                continue;
            }

            $totalRequired += $remaining;
            $teacherTotalRemaining[$ta->teacher_id] = ($teacherTotalRemaining[$ta->teacher_id] ?? 0) + $remaining;

            $allowedDays = array_values(array_intersect(
                $activeDays,
                $ta->teacher->normalizedAvailableDays(),
            ));

            $workItems[] = [
                'assignment' => $ta,
                'remaining' => $remaining,
                'allowed_days' => $allowedDays,
            ];
        }

        // Expand into blocks (e.g. 4 JP -> [2, 2], 3 JP -> [2, 1])
        /** @var list<array{
         *     assignment: TeachingAssignment,
         *     block_size: int,
         *     allowed_days: list<int>,
         *     teacher_load: int
         * }> $blocks */
        $blocks = [];
        foreach ($workItems as $item) {
            $ta = $item['assignment'];
            foreach ($this->splitIntoBlocks($item['remaining']) as $size) {
                $blocks[] = [
                    'assignment' => $ta,
                    'block_size' => $size,
                    'allowed_days' => $item['allowed_days'],
                    'teacher_load' => $teacherTotalRemaining[$ta->teacher_id] ?? 0,
                ];
            }
        }

        // MRV heuristic: fewest available teacher days first, then highest teacher load, then larger block
        usort($blocks, static function (array $a, array $b): int {
            $dayCmp = count($a['allowed_days']) <=> count($b['allowed_days']);
            if ($dayCmp !== 0) {
                return $dayCmp;
            }

            $loadCmp = $b['teacher_load'] <=> $a['teacher_load'];
            if ($loadCmp !== 0) {
                return $loadCmp;
            }

            return $b['block_size'] <=> $a['block_size'];
        });

        /** @var list<array{
         *     academic_period_id: int,
         *     teaching_assignment_id: int,
         *     class_id: int,
         *     subject_id: int,
         *     teacher_id: int,
         *     day_of_week: int,
         *     period_number: int,
         *     start_time: string,
         *     end_time: string,
         *     room: null,
         *     created_at: Carbon,
         *     updated_at: Carbon
         * }> $toInsert */
        $toInsert = [];
        /** @var array<int, array{class_name: string, subject_name: string, teacher_name: string, remaining_jp: int, reason: string}> $unplacedByAssignment */
        $unplacedByAssignment = [];
        $now = now();

        foreach ($blocks as $block) {
            $ta = $block['assignment'];
            $allowedDays = $block['allowed_days'];
            $blockSize = $block['block_size'];

            if ($allowedDays === []) {
                $this->recordUnplaced(
                    $unplacedByAssignment,
                    $ta,
                    $blockSize,
                    'Guru tidak memiliki hari tersedia yang cocok dengan hari aktif madrasah.',
                );

                continue;
            }

            $placed = $this->tryPlaceBlock(
                $ta,
                $blockSize,
                $allowedDays,
                $segmentsByDay,
                $classBusy,
                $teacherBusy,
                $classDayLoad,
                $teacherDayLoad,
                $classSubjectDayCount,
            );

            if ($placed !== null) {
                foreach ($placed['slots'] as $slot) {
                    $toInsert[] = [
                        'academic_period_id' => $academicPeriodId,
                        'teaching_assignment_id' => $ta->id,
                        'class_id' => $ta->class_id,
                        'subject_id' => $ta->subject_id,
                        'teacher_id' => $ta->teacher_id,
                        'day_of_week' => $placed['day'],
                        'period_number' => (int) ($slot['period_number'] ?? 1),
                        'start_time' => $slot['start_time'],
                        'end_time' => $slot['end_time'],
                        'room' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                continue;
            }

            // Fallback: split multi-JP block into single 1-JP slots and retry
            if ($blockSize > 1) {
                $failedUnits = 0;
                for ($u = 0; $u < $blockSize; $u++) {
                    $singlePlaced = $this->tryPlaceBlock(
                        $ta,
                        1,
                        $allowedDays,
                        $segmentsByDay,
                        $classBusy,
                        $teacherBusy,
                        $classDayLoad,
                        $teacherDayLoad,
                        $classSubjectDayCount,
                    );

                    if ($singlePlaced !== null) {
                        foreach ($singlePlaced['slots'] as $slot) {
                            $toInsert[] = [
                                'academic_period_id' => $academicPeriodId,
                                'teaching_assignment_id' => $ta->id,
                                'class_id' => $ta->class_id,
                                'subject_id' => $ta->subject_id,
                                'teacher_id' => $ta->teacher_id,
                                'day_of_week' => $singlePlaced['day'],
                                'period_number' => (int) ($slot['period_number'] ?? 1),
                                'start_time' => $slot['start_time'],
                                'end_time' => $slot['end_time'],
                                'room' => null,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }
                    } else {
                        $failedUnits++;
                    }
                }

                if ($failedUnits > 0) {
                    $this->recordUnplaced(
                        $unplacedByAssignment,
                        $ta,
                        $failedUnits,
                        'Slot kelas/guru pada hari tersedia sudah penuh.',
                    );
                }
            } else {
                $this->recordUnplaced(
                    $unplacedByAssignment,
                    $ta,
                    1,
                    'Slot kelas/guru pada hari tersedia sudah penuh.',
                );
            }
        }

        // Write all results inside one short SQLite WAL-safe transaction
        DB::transaction(function () use ($academicPeriodId, $clearExisting, $toInsert): void {
            if ($clearExisting) {
                LessonSchedule::query()
                    ->where('academic_period_id', $academicPeriodId)
                    ->delete();
            }

            if ($toInsert !== []) {
                foreach (array_chunk($toInsert, 100) as $chunk) {
                    LessonSchedule::query()->insert($chunk);
                }
            }
        });

        return [
            'placed_slots' => count($toInsert),
            'total_required_slots' => $totalRequired,
            'unplaced' => array_values($unplacedByAssignment),
        ];
    }

    /**
     * @param  list<ScheduleSlot>  $slots
     * @return list<list<ScheduleSlot>>
     */
    private function extractContiguousLessonSegments(array $slots): array
    {
        $segments = [];
        $current = [];

        foreach ($slots as $slot) {
            if ($slot['type'] === 'lesson') {
                $current[] = $slot;
            } elseif ($current !== []) {
                $segments[] = $current;
                $current = [];
            }
        }

        if ($current !== []) {
            $segments[] = $current;
        }

        return $segments;
    }

    /**
     * @return list<int>
     */
    private function splitIntoBlocks(int $jp): array
    {
        $blocks = [];
        $remaining = $jp;

        while ($remaining > 0) {
            if ($remaining >= 2) {
                $blocks[] = 2;
                $remaining -= 2;
            } else {
                $blocks[] = 1;
                $remaining -= 1;
            }
        }

        return $blocks;
    }

    /**
     * @param  list<int>  $allowedDays
     * @param  array<int, list<list<ScheduleSlot>>>  $segmentsByDay
     * @param  array<int, array<int, list<array{start: string, end: string}>>>  $classBusy
     * @param  array<int, array<int, list<array{start: string, end: string}>>>  $teacherBusy
     * @param  array<int, array<int, int>>  $classDayLoad
     * @param  array<int, array<int, int>>  $teacherDayLoad
     * @param  array<int, array<string, int>>  $classSubjectDayCount
     * @return array{day: int, slots: list<ScheduleSlot>}|null
     */
    private function tryPlaceBlock(
        TeachingAssignment $ta,
        int $blockSize,
        array $allowedDays,
        array $segmentsByDay,
        array &$classBusy,
        array &$teacherBusy,
        array &$classDayLoad,
        array &$teacherDayLoad,
        array &$classSubjectDayCount,
    ): ?array {
        $pairKey = "{$ta->class_id}:{$ta->subject_id}";
        $bestScore = PHP_INT_MAX;
        $bestCandidate = null;

        foreach ($allowedDays as $day) {
            $segments = $segmentsByDay[$day] ?? [];
            $sameSubjectCount = $classSubjectDayCount[$day][$pairKey] ?? 0;
            $cLoad = $classDayLoad[$day][$ta->class_id] ?? 0;
            $tLoad = $teacherDayLoad[$day][$ta->teacher_id] ?? 0;

            foreach ($segments as $segment) {
                $segLen = count($segment);
                if ($segLen < $blockSize) {
                    continue;
                }

                for ($startIdx = 0; $startIdx <= $segLen - $blockSize; $startIdx++) {
                    $slice = array_slice($segment, $startIdx, $blockSize);

                    if (! $this->isSliceFree($day, $ta->class_id, $ta->teacher_id, $slice, $classBusy, $teacherBusy)) {
                        continue;
                    }

                    // Lower score is better:
                    // - Strongly avoid same subject twice on the same day (+1000)
                    // - Balance daily load for class (*10) and teacher (*5)
                    // - Prefer earlier period slots slightly (+startIdx)
                    $score = ($sameSubjectCount * 1000) + ($cLoad * 10) + ($tLoad * 5) + $startIdx;

                    if ($score < $bestScore) {
                        $bestScore = $score;
                        $bestCandidate = [
                            'day' => $day,
                            'slots' => $slice,
                        ];
                    }
                }
            }
        }

        if ($bestCandidate === null) {
            return null;
        }

        $chosenDay = $bestCandidate['day'];
        foreach ($bestCandidate['slots'] as $slot) {
            $classBusy[$chosenDay][$ta->class_id][] = [
                'start' => $slot['start_time'],
                'end' => $slot['end_time'],
            ];
            $teacherBusy[$chosenDay][$ta->teacher_id][] = [
                'start' => $slot['start_time'],
                'end' => $slot['end_time'],
            ];
        }

        $count = count($bestCandidate['slots']);
        $classDayLoad[$chosenDay][$ta->class_id] = ($classDayLoad[$chosenDay][$ta->class_id] ?? 0) + $count;
        $teacherDayLoad[$chosenDay][$ta->teacher_id] = ($teacherDayLoad[$chosenDay][$ta->teacher_id] ?? 0) + $count;
        $classSubjectDayCount[$chosenDay][$pairKey] = ($classSubjectDayCount[$chosenDay][$pairKey] ?? 0) + $count;

        return $bestCandidate;
    }

    /**
     * @param  list<ScheduleSlot>  $slice
     * @param  array<int, array<int, list<array{start: string, end: string}>>>  $classBusy
     * @param  array<int, array<int, list<array{start: string, end: string}>>>  $teacherBusy
     */
    private function isSliceFree(
        int $day,
        int $classId,
        int $teacherId,
        array $slice,
        array $classBusy,
        array $teacherBusy,
    ): bool {
        $classIntervals = $classBusy[$day][$classId] ?? [];
        $teacherIntervals = $teacherBusy[$day][$teacherId] ?? [];

        foreach ($slice as $slot) {
            foreach ($classIntervals as $busy) {
                if ($busy['start'] < $slot['end_time'] && $busy['end'] > $slot['start_time']) {
                    return false;
                }
            }

            foreach ($teacherIntervals as $busy) {
                if ($busy['start'] < $slot['end_time'] && $busy['end'] > $slot['start_time']) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @param  array<int, array{class_name: string, subject_name: string, teacher_name: string, remaining_jp: int, reason: string}>  $unplacedByAssignment
     */
    private function recordUnplaced(
        array &$unplacedByAssignment,
        TeachingAssignment $ta,
        int $jpCount,
        string $reason,
    ): void {
        if (isset($unplacedByAssignment[$ta->id])) {
            $unplacedByAssignment[$ta->id]['remaining_jp'] += $jpCount;

            return;
        }

        $unplacedByAssignment[$ta->id] = [
            'class_name' => $ta->schoolClass->nama,
            'subject_name' => $ta->subject->nama,
            'teacher_name' => $ta->teacher->nama,
            'remaining_jp' => $jpCount,
            'reason' => $reason,
        ];
    }
}
