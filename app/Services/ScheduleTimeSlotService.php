<?php

namespace App\Services;

use App\Models\SystemSetting;

/**
 * @phpstan-type ScheduleSlot array{
 *     period_number: int|null,
 *     label: string,
 *     type: 'lesson'|'break'|'ceremony',
 *     start_time: string,
 *     end_time: string
 * }
 * @phpstan-type ScheduleTimeSlotsConfig array{
 *     active_days: list<int>,
 *     regular_slots: list<ScheduleSlot>,
 *     friday_slots: list<ScheduleSlot>
 * }
 */
class ScheduleTimeSlotService
{
    public const SETTING_KEY = 'schedule_time_slots';

    /**
     * @return ScheduleTimeSlotsConfig
     */
    public function getConfig(): array
    {
        $raw = SystemSetting::getValue(self::SETTING_KEY);
        if (! is_string($raw) || trim($raw) === '') {
            return $this->defaultConfig();
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return $this->defaultConfig();
        }

        return $this->normalizeConfig($decoded);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return ScheduleTimeSlotsConfig
     */
    public function saveConfig(array $input): array
    {
        $normalized = $this->normalizeConfig($input);

        SystemSetting::setValue(
            self::SETTING_KEY,
            json_encode($normalized, JSON_UNESCAPED_UNICODE) ?: '{}',
        );

        return $normalized;
    }

    /**
     * @return ScheduleTimeSlotsConfig
     */
    public function defaultConfig(): array
    {
        return [
            'active_days' => [1, 2, 3, 4, 5, 6],
            'regular_slots' => [
                ['period_number' => null, 'label' => 'Pembiasaan / Doa Pagi', 'type' => 'ceremony', 'start_time' => '07:00', 'end_time' => '07:30'],
                ['period_number' => 1, 'label' => 'Jam ke-1', 'type' => 'lesson', 'start_time' => '07:30', 'end_time' => '08:10'],
                ['period_number' => 2, 'label' => 'Jam ke-2', 'type' => 'lesson', 'start_time' => '08:10', 'end_time' => '08:50'],
                ['period_number' => 3, 'label' => 'Jam ke-3', 'type' => 'lesson', 'start_time' => '08:50', 'end_time' => '09:30'],
                ['period_number' => 4, 'label' => 'Jam ke-4', 'type' => 'lesson', 'start_time' => '09:30', 'end_time' => '10:10'],
                ['period_number' => null, 'label' => 'Istirahat 1', 'type' => 'break', 'start_time' => '10:10', 'end_time' => '10:30'],
                ['period_number' => 5, 'label' => 'Jam ke-5', 'type' => 'lesson', 'start_time' => '10:30', 'end_time' => '11:10'],
                ['period_number' => 6, 'label' => 'Jam ke-6', 'type' => 'lesson', 'start_time' => '11:10', 'end_time' => '11:50'],
                ['period_number' => null, 'label' => 'Istirahat / Dzuhur', 'type' => 'break', 'start_time' => '11:50', 'end_time' => '12:30'],
                ['period_number' => 7, 'label' => 'Jam ke-7', 'type' => 'lesson', 'start_time' => '12:30', 'end_time' => '13:10'],
                ['period_number' => 8, 'label' => 'Jam ke-8', 'type' => 'lesson', 'start_time' => '13:10', 'end_time' => '13:50'],
            ],
            'friday_slots' => [
                ['period_number' => null, 'label' => 'Pembiasaan Jumat / Yasin', 'type' => 'ceremony', 'start_time' => '07:00', 'end_time' => '07:30'],
                ['period_number' => 1, 'label' => 'Jam ke-1', 'type' => 'lesson', 'start_time' => '07:30', 'end_time' => '08:05'],
                ['period_number' => 2, 'label' => 'Jam ke-2', 'type' => 'lesson', 'start_time' => '08:05', 'end_time' => '08:40'],
                ['period_number' => 3, 'label' => 'Jam ke-3', 'type' => 'lesson', 'start_time' => '08:40', 'end_time' => '09:15'],
                ['period_number' => null, 'label' => 'Istirahat', 'type' => 'break', 'start_time' => '09:15', 'end_time' => '09:35'],
                ['period_number' => 4, 'label' => 'Jam ke-4', 'type' => 'lesson', 'start_time' => '09:35', 'end_time' => '10:10'],
                ['period_number' => 5, 'label' => 'Jam ke-5', 'type' => 'lesson', 'start_time' => '10:10', 'end_time' => '10:45'],
            ],
        ];
    }

    /**
     * @param  ScheduleTimeSlotsConfig|null  $config
     * @return list<ScheduleSlot>
     */
    public function slotsForDay(int $dayOfWeek, ?array $config = null): array
    {
        $cfg = $config ?? $this->getConfig();

        return $dayOfWeek === 5 ? $cfg['friday_slots'] : $cfg['regular_slots'];
    }

    /**
     * @param  ScheduleTimeSlotsConfig|null  $config
     * @return list<ScheduleSlot>
     */
    public function lessonSlotsForDay(int $dayOfWeek, ?array $config = null): array
    {
        return array_values(array_filter(
            $this->slotsForDay($dayOfWeek, $config),
            static fn (array $slot): bool => $slot['type'] === 'lesson',
        ));
    }

    /**
     * @param  ScheduleTimeSlotsConfig|null  $config
     * @return ScheduleSlot|null
     */
    public function findLessonSlot(int $dayOfWeek, int $periodNumber, ?array $config = null): ?array
    {
        foreach ($this->lessonSlotsForDay($dayOfWeek, $config) as $slot) {
            if ($slot['period_number'] === $periodNumber) {
                return $slot;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return ScheduleTimeSlotsConfig
     */
    private function normalizeConfig(array $input): array
    {
        $defaults = $this->defaultConfig();

        $rawDays = is_array($input['active_days'] ?? null) ? $input['active_days'] : $defaults['active_days'];
        $activeDays = array_values(array_unique(array_filter(
            array_map(static fn ($d): int => (int) $d, $rawDays),
            static fn (int $d): bool => $d >= 1 && $d <= 6,
        )));
        sort($activeDays);
        if ($activeDays === []) {
            $activeDays = $defaults['active_days'];
        }

        $regular = $this->normalizeSlotList(
            is_array($input['regular_slots'] ?? null) ? $input['regular_slots'] : $defaults['regular_slots'],
        );
        if ($regular === []) {
            $regular = $defaults['regular_slots'];
        }

        $friday = $this->normalizeSlotList(
            is_array($input['friday_slots'] ?? null) ? $input['friday_slots'] : $defaults['friday_slots'],
        );
        if ($friday === []) {
            $friday = $defaults['friday_slots'];
        }

        return [
            'active_days' => $activeDays,
            'regular_slots' => $regular,
            'friday_slots' => $friday,
        ];
    }

    /**
     * @param  array<mixed>  $slots
     * @return list<ScheduleSlot>
     */
    private function normalizeSlotList(array $slots): array
    {
        $result = [];
        $periodCounter = 0;

        foreach ($slots as $slot) {
            if (! is_array($slot)) {
                continue;
            }

            $rawType = (string) ($slot['type'] ?? 'lesson');
            $type = in_array($rawType, ['lesson', 'break', 'ceremony'], true) ? $rawType : 'lesson';

            $startTime = trim((string) ($slot['start_time'] ?? ''));
            $endTime = trim((string) ($slot['end_time'] ?? ''));

            if (! preg_match('/^\d{2}:\d{2}$/', $startTime) || ! preg_match('/^\d{2}:\d{2}$/', $endTime)) {
                continue;
            }

            if ($endTime <= $startTime) {
                continue;
            }

            $periodNumber = null;
            if ($type === 'lesson') {
                $periodCounter++;
                $periodNumber = $periodCounter;
            }

            $label = trim((string) ($slot['label'] ?? ''));
            if ($label === '') {
                $label = match ($type) {
                    'break' => 'Istirahat',
                    'ceremony' => 'Pembiasaan / Upacara',
                    default => 'Jam ke-'.$periodNumber,
                };
            }

            $result[] = [
                'period_number' => $periodNumber,
                'label' => mb_substr($label, 0, 80),
                'type' => $type,
                'start_time' => $startTime,
                'end_time' => $endTime,
            ];
        }

        return $result;
    }
}
