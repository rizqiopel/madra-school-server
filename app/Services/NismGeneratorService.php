<?php

namespace App\Services;

use App\Models\SchoolProfile;
use App\Models\Student;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class NismGeneratorService
{
    /**
     * Generate the next 18-digit NISM following SK Dirjen Pendis No. 363/2017:
     * 12-digit NSM + 2-digit entry year (YY) + 4-digit sequential book number (0001..9999).
     */
    public function generate(?CarbonInterface $entryDate = null): string
    {
        $nsm = $this->resolveValidatedNsm();
        $yearTwoDigits = ($entryDate ?? now())->format('y');
        $prefix = $nsm.$yearTwoDigits;

        $latestNism = Student::withTrashed()
            ->whereNotNull('nism')
            ->where('nism', 'like', "{$prefix}%")
            ->orderByDesc('nism')
            ->value('nism');

        $nextSequence = 1;
        if (is_string($latestNism) && strlen($latestNism) === 18) {
            $lastSeq = (int) substr($latestNism, 14, 4);
            $nextSequence = $lastSeq + 1;
        }

        if ($nextSequence > 9999) {
            throw new RuntimeException("Nomor urut NISM untuk tahun masuk 20{$yearTwoDigits} sudah mencapai batas 9999.");
        }

        return $prefix.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
    }

    public function generateForStudent(Student $student): string
    {
        if (is_string($student->nism) && $student->nism !== '') {
            return $student->nism;
        }

        return DB::transaction(function () use ($student): string {
            $nism = $this->generate($student->tanggal_masuk);
            $student->update(['nism' => $nism]);

            return $nism;
        });
    }

    public function generateBulk(): int
    {
        $this->resolveValidatedNsm();

        $students = Student::query()
            ->where('status', 'aktif')
            ->where(function ($q): void {
                $q->whereNull('nism')->orWhere('nism', '');
            })
            ->orderBy('tanggal_masuk')
            ->orderBy('nama')
            ->get();

        $generated = 0;

        DB::transaction(function () use ($students, &$generated): void {
            foreach ($students as $student) {
                $nism = $this->generate($student->tanggal_masuk);
                $student->update(['nism' => $nism]);
                $generated++;
            }
        });

        return $generated;
    }

    public function hasValidNsm(): bool
    {
        $nsm = SchoolProfile::current()?->nsm;

        return is_string($nsm) && preg_match('/^\d{12}$/', $nsm) === 1;
    }

    protected function resolveValidatedNsm(): string
    {
        $nsm = SchoolProfile::current()?->nsm;

        if (! is_string($nsm) || preg_match('/^\d{12}$/', $nsm) !== 1) {
            throw new RuntimeException('NSM madrasah (12 digit angka) belum diisi di menu Identitas Madrasah.');
        }

        return $nsm;
    }
}
