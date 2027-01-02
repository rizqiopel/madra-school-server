<?php

namespace App\Services;

use App\Models\AcademicPeriod;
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
    public const DEFAULT_FORMAT = '{seq}/{kode_jabatan}/{klasifikasi}/{bulan}/{tahun}';

    public const DEFAULT_STANDARD = 'pma_2026';

    public const DEFAULT_PAPER_SIZE = 'A4';

    /**
     * @var array<string, string>
     */
    public const NATURE_LABELS = [
        'B' => 'Biasa',
        'P' => 'Penting',
        'S' => 'Segera',
        'R' => 'Rahasia',
    ];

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
     * @return array{sequence: int, year: int}
     */
    public function nextOutgoingSequence(Carbon|string|null $date = null): array
    {
        $carbon = $this->parseDate($date);
        $year = (int) $carbon->format('Y');
        $start = $this->sequenceStart();

        if ($this->resetMode() === 'never') {
            /** @var int|string|null $maxGlobal */
            $maxGlobal = OutgoingLetter::withTrashed()->max('sequence_number');

            /** @var int|string|null $maxYear */
            $maxYear = OutgoingLetter::withTrashed()
                ->where('sequence_year', $year)
                ->max('sequence_number');

            $nextSequence = max(((int) $maxGlobal) + 1, ((int) $maxYear) + 1, $start);
        } else {
            /** @var int|string|null $maxYear */
            $maxYear = OutgoingLetter::withTrashed()
                ->where('sequence_year', $year)
                ->max('sequence_number');

            $nextSequence = max(((int) $maxYear) + 1, $start);
        }

        return [
            'sequence' => $nextSequence,
            'year' => $year,
        ];
    }

    /**
     * @return array{sequence: int, year: int, letter_number: string}
     */
    public function nextOutgoingNumber(
        ?LetterClassification $classification = null,
        Carbon|string|null $date = null,
        ?string $formatOverride = null,
        ?string $sifatCode = null,
    ): array {
        $carbon = $this->parseDate($date);
        $seqData = $this->nextOutgoingSequence($carbon);

        $letterNumber = $this->formatOutgoingNumber(
            sequence: $seqData['sequence'],
            date: $carbon,
            classificationCode: $classification->code ?? 'UM.00',
            formatOverride: $formatOverride,
            sifatCode: $sifatCode,
        );

        return [
            'sequence' => $seqData['sequence'],
            'year' => $seqData['year'],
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
        ?string $sifatCode = null,
        ?string $academicYearOverride = null,
    ): string {
        $carbon = $this->parseDate($date);
        $format = $formatOverride ?: $this->numberFormat();
        $institutionCode = $institutionCodeOverride ?: $this->institutionCode();
        $padding = max(1, min(6, $paddingOverride ?? $this->sequencePadding()));
        $upperSifat = strtoupper(trim((string) $sifatCode));
        $resolvedSifat = array_key_exists($upperSifat, self::NATURE_LABELS)
            ? $upperSifat
            : $this->defaultNatureCode();
        $academicYear = $academicYearOverride !== null && trim($academicYearOverride) !== ''
            ? trim($academicYearOverride)
            : $this->activeAcademicYearSlug();

        $replacements = [
            '{seq}' => str_pad((string) $sequence, $padding, '0', STR_PAD_LEFT),
            '{sifat}' => $resolvedSifat,
            '{instansi}' => $institutionCode,
            '{kode_jabatan}' => $this->positionCode(),
            '{kode_naskah}' => $this->documentTypeCode(),
            '{klasifikasi}' => trim($classificationCode) !== '' ? trim($classificationCode) : 'UM.00',
            '{bulan}' => $carbon->format('m'),
            '{bulan_romawi}' => $this->toRomanMonth((int) $carbon->format('n')),
            '{tahun}' => $carbon->format('Y'),
            '{tahun_ajaran}' => $academicYear,
        ];

        return strtr($format, $replacements);
    }

    /**
     * @return list<array{key: string, label: string, description: string, format: string, example: string}>
     */
    public function presets(): array
    {
        $definitions = [
            [
                'key' => 'pma_2026',
                'label' => 'Standar Kemenag — PMA 12/2026 (Surat Dinas)',
                'description' => 'Format resmi Tata Naskah Dinas Kemenag terbaru (PMA Nomor 12 Tahun 2026): Nomor Urut / Kode Jabatan / Klasifikasi Arsip / Bulan / Tahun.',
                'format' => '{seq}/{kode_jabatan}/{klasifikasi}/{bulan}/{tahun}',
            ],
            [
                'key' => 'pma_2026_khusus',
                'label' => 'Standar Kemenag — PMA 12/2026 (Naskah Khusus / BA)',
                'description' => 'Format PMA 12/2026 dengan tambahan akronim kode naskah khusus (BA/ST/SK) sebelum bulan & tahun.',
                'format' => '{seq}/{kode_jabatan}/{klasifikasi}/{kode_naskah}/{bulan}/{tahun}',
            ],
            [
                'key' => 'madrasah_romawi',
                'label' => 'Standar Madrasah (Bulan Romawi)',
                'description' => 'Format umum madrasah dengan bulan angka Romawi.',
                'format' => '{seq}/{instansi}/{klasifikasi}/{bulan_romawi}/{tahun}',
            ],
            [
                'key' => 'kemenag_kma',
                'label' => 'Standar Kemenag Lama (KMA 9/2016 — Sifat & Bulan)',
                'description' => 'Format lama dengan kode sifat surat di depan dan bulan 2 digit.',
                'format' => '{sifat}-{seq}/{instansi}/{klasifikasi}/{bulan}/{tahun}',
            ],
            [
                'key' => 'yayasan_swasta',
                'label' => 'Yayasan / Madrasah Swasta',
                'description' => 'Menempatkan kode klasifikasi sebelum kode madrasah/yayasan.',
                'format' => '{seq}/{klasifikasi}/{instansi}/{bulan_romawi}/{tahun}',
            ],
            [
                'key' => 'ringkas_madrasah',
                'label' => 'Ringkas Tanpa Klasifikasi',
                'description' => 'Format singkat tanpa menyertakan kode klasifikasi.',
                'format' => '{seq}/{instansi}/{bulan_romawi}/{tahun}',
            ],
            [
                'key' => 'tahun_ajaran',
                'label' => 'Berbasis Tahun Pelajaran',
                'description' => 'Menyertakan tahun pelajaran aktif pada akhir nomor surat.',
                'format' => '{seq}/{instansi}/{klasifikasi}/{tahun_ajaran}',
            ],
        ];

        $sequence = $this->sequenceStart();
        $now = Carbon::now();

        return array_map(fn (array $item): array => [
            'key' => $item['key'],
            'label' => $item['label'],
            'description' => $item['description'],
            'format' => $item['format'],
            'example' => $this->formatOutgoingNumber(
                sequence: $sequence,
                date: $now,
                classificationCode: 'PP.00',
                formatOverride: $item['format'],
            ),
        ], $definitions);
    }

    /**
     * @return list<array{code: string, label: string}>
     */
    public function natureOptions(): array
    {
        $options = [];
        foreach (self::NATURE_LABELS as $code => $label) {
            $options[] = [
                'code' => $code,
                'label' => $label,
            ];
        }

        return $options;
    }

    public function natureLabel(?string $code): string
    {
        $upper = strtoupper(trim((string) $code));

        return self::NATURE_LABELS[$upper] ?? 'Biasa';
    }

    public function defaultNatureCode(): string
    {
        $saved = strtoupper(trim((string) (SystemSetting::getValue('letter_default_nature', 'B') ?? 'B')));

        return array_key_exists($saved, self::NATURE_LABELS) ? $saved : 'B';
    }

    public function sequenceStart(): int
    {
        $saved = (int) (SystemSetting::getValue('letter_sequence_start', '1') ?? '1');

        return max(1, min(99999, $saved));
    }

    public function resetMode(): string
    {
        $saved = SystemSetting::getValue('letter_sequence_reset', 'yearly');

        return $saved === 'never' ? 'never' : 'yearly';
    }

    public function activeAcademicYearSlug(): string
    {
        $period = AcademicPeriod::active();
        if ($period !== null && trim($period->tahun_ajaran) !== '') {
            return str_replace('/', '-', trim($period->tahun_ajaran));
        }

        $year = Carbon::now()->year;

        return sprintf('%d-%d', $year, $year + 1);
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

    public function positionCode(): string
    {
        $saved = SystemSetting::getValue('letter_position_code');
        if (is_string($saved) && trim($saved) !== '') {
            return trim($saved);
        }

        return $this->institutionCode();
    }

    public function documentTypeCode(): string
    {
        $saved = SystemSetting::getValue('letter_document_type_code');

        return is_string($saved) && trim($saved) !== '' ? strtoupper(trim($saved)) : 'SD';
    }

    public function letterStandard(): string
    {
        $saved = SystemSetting::getValue('letter_standard', self::DEFAULT_STANDARD);

        return $saved === 'klasik' ? 'klasik' : 'pma_2026';
    }

    public function paperSize(): string
    {
        $saved = strtoupper(trim((string) (SystemSetting::getValue('letter_paper_size', self::DEFAULT_PAPER_SIZE) ?? self::DEFAULT_PAPER_SIZE)));

        return $saved === 'F4' ? 'F4' : 'A4';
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
