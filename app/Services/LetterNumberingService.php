<?php

namespace App\Services;

use App\Models\IncomingLetter;
use App\Models\LetterClassification;
use App\Models\LetterRequest;
use App\Models\OutgoingLetter;
use App\Models\SchoolProfile;
use App\Models\SystemSetting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class LetterNumberingService
{
    public const DEFAULT_FORMAT = '{seq}/{instansi}/{klasifikasi}/{bulan_romawi}/{tahun}';

    /**
     * @return array{sequence: int, year: int, agenda_number: string}
     */
    public function nextIncomingAgenda(Carbon|string|null $date = null): array
    {
        $carbon = $this->parseDate($date);
        $year = (int) $carbon->format('Y');

        /** @var int|string|null $max */
        $max = IncomingLetter::withTrashed()
            ->where('agenda_year', $year)
            ->max('agenda_sequence');

        $nextSequence = ((int) $max) + 1;
        $padded = str_pad((string) $nextSequence, $this->sequencePadding(), '0', STR_PAD_LEFT);

        return [
            'sequence' => $nextSequence,
            'year' => $year,
            'agenda_number' => sprintf('SM/%s/%d', $padded, $year),
        ];
    }

    /**
     * @return array{sequence: int, year: int, letter_number: string}
     */
    public function nextOutgoingNumber(
        ?LetterClassification $classification = null,
        Carbon|string|null $date = null,
    ): array {
        $carbon = $this->parseDate($date);
        $year = (int) $carbon->format('Y');

        /** @var int|string|null $max */
        $max = OutgoingLetter::withTrashed()
            ->where('sequence_year', $year)
            ->max('sequence_number');

        $nextSequence = ((int) $max) + 1;
        $letterNumber = $this->formatOutgoingNumber(
            sequence: $nextSequence,
            date: $carbon,
            classificationCode: $classification->code ?? 'UM.00',
        );

        return [
            'sequence' => $nextSequence,
            'year' => $year,
            'letter_number' => $letterNumber,
        ];
    }

    public function nextRequestNumber(Carbon|string|null $date = null): string
    {
        $carbon = $this->parseDate($date);
        $year = (int) $carbon->format('Y');
        $prefix = sprintf('REQ/%d/', $year);

        $count = LetterRequest::query()
            ->where('request_number', 'like', $prefix.'%')
            ->count();

        $next = $count + 1;

        while (LetterRequest::query()->where('request_number', $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT))->exists()) {
            $next++;
        }

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public function formatOutgoingNumber(
        int $sequence,
        Carbon|string|null $date = null,
        string $classificationCode = 'UM.00',
        ?string $formatOverride = null,
        ?string $institutionCodeOverride = null,
        ?int $paddingOverride = null,
    ): string {
        $carbon = $this->parseDate($date);
        $format = $formatOverride ?: $this->numberFormat();
        $institutionCode = $institutionCodeOverride ?: $this->institutionCode();
        $padding = max(1, min(6, $paddingOverride ?? $this->sequencePadding()));

        $replacements = [
            '{seq}' => str_pad((string) $sequence, $padding, '0', STR_PAD_LEFT),
            '{instansi}' => $institutionCode,
            '{klasifikasi}' => trim($classificationCode) !== '' ? trim($classificationCode) : 'UM.00',
            '{bulan}' => $carbon->format('m'),
            '{bulan_romawi}' => $this->toRomanMonth((int) $carbon->format('n')),
            '{tahun}' => $carbon->format('Y'),
        ];

        return strtr($format, $replacements);
    }

    public function numberFormat(): string
    {
        $saved = SystemSetting::getValue('letter_number_format');

        return is_string($saved) && trim($saved) !== '' ? trim($saved) : self::DEFAULT_FORMAT;
    }

    public function institutionCode(): string
    {
        $saved = SystemSetting::getValue('letter_institution_code');
        if (is_string($saved) && trim($saved) !== '') {
            return trim($saved);
        }

        $school = SchoolProfile::current();
        if ($school !== null) {
            $jenjang = strtoupper(trim($school->jenjang));
            $suffix = $school->status_madrasah === 'negeri' ? 'N' : '';
            $short = Str::upper(Str::slug($jenjang.$suffix, ''));
            if ($short !== '') {
                return $short;
            }
        }

        return 'MADRA';
    }

    public function sequencePadding(): int
    {
        $saved = (int) (SystemSetting::getValue('letter_sequence_padding', '3') ?? '3');

        return max(1, min(6, $saved));
    }

    public function toRomanMonth(int $month): string
    {
        return match ($month) {
            1 => 'I',
            2 => 'II',
            3 => 'III',
            4 => 'IV',
            5 => 'V',
            6 => 'VI',
            7 => 'VII',
            8 => 'VIII',
            9 => 'IX',
            10 => 'X',
            11 => 'XI',
            12 => 'XII',
            default => (string) $month,
        };
    }

    private function parseDate(Carbon|string|null $date): Carbon
    {
        if ($date instanceof Carbon) {
            return $date;
        }

        if (is_string($date) && trim($date) !== '') {
            return Carbon::parse($date);
        }

        return Carbon::now();
    }
}
