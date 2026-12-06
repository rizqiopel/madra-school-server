<?php

namespace App\Support;

use Carbon\CarbonInterface;

class DurationFormatter
{
    public static function ageYears(?CarbonInterface $birthDate, ?CarbonInterface $reference = null): ?int
    {
        if ($birthDate === null) {
            return null;
        }

        $now = $reference ?? now();
        if ($birthDate->greaterThan($now)) {
            return 0;
        }

        return (int) $birthDate->diffInYears($now);
    }

    public static function formatIndonesianDuration(?CarbonInterface $from, ?CarbonInterface $to = null): ?string
    {
        if ($from === null) {
            return null;
        }

        $end = $to ?? now();
        if ($from->greaterThan($end)) {
            return '0 bulan';
        }

        $diff = $from->diff($end);
        $years = $diff->y;
        $months = $diff->m;

        if ($years > 0 && $months > 0) {
            return "{$years} tahun {$months} bulan";
        }

        if ($years > 0) {
            return "{$years} tahun";
        }

        if ($months > 0) {
            return "{$months} bulan";
        }

        return '< 1 bulan';
    }
}
