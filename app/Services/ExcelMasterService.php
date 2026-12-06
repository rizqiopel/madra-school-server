<?php

namespace App\Services;

use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;

class ExcelMasterService
{
    public const TYPE_TEACHERS = 'teachers';

    public const TYPE_STUDENTS = 'students';

    public function buildTemplate(string $type): string
    {
        $this->assertValidType($type);

        $path = $this->tempFilePath("template-{$type}");
        $writer = new Writer;
        $writer->openToFile($path);

        if ($type === self::TYPE_TEACHERS) {
            $writer->addRow(Row::fromValues(['nip', 'nuptk', 'nama', 'telepon', 'status']));
            $writer->addRow(Row::fromValues(['198501012010011001', '1234567890123456', 'Contoh Guru, S.Pd.', '081234567890', 'aktif']));
        } else {
            $writer->addRow(Row::fromValues(['nisn', 'nism', 'nama', 'jenis_kelamin', 'status']));
            $writer->addRow(Row::fromValues(['0012345678', '', 'Contoh Siswa', 'L', 'aktif']));
        }

        $writer->close();

        return $path;
    }

    public function export(string $type): string
    {
        $this->assertValidType($type);

        $path = $this->tempFilePath("export-{$type}");
        $writer = new Writer;
        $writer->openToFile($path);

        if ($type === self::TYPE_TEACHERS) {
            $writer->addRow(Row::fromValues(['nip', 'nuptk', 'nama', 'telepon', 'status']));

            Teacher::query()->orderBy('nama')->chunk(200, function ($teachers) use ($writer): void {
                foreach ($teachers as $teacher) {
                    $writer->addRow(Row::fromValues([
                        $teacher->nip ?? '',
                        $teacher->nuptk ?? '',
                        $teacher->nama,
                        $teacher->telepon ?? '',
                        $teacher->status,
                    ]));
                }
            });
        } else {
            $writer->addRow(Row::fromValues(['nisn', 'nism', 'nama', 'jenis_kelamin', 'status']));

            Student::query()->orderBy('nama')->chunk(200, function ($students) use ($writer): void {
                foreach ($students as $student) {
                    $writer->addRow(Row::fromValues([
                        $student->nisn,
                        $student->nism ?? '',
                        $student->nama,
                        $student->jenis_kelamin,
                        $student->status,
                    ]));
                }
            });
        }

        $writer->close();

        return $path;
    }

    /**
     * @return array{
     *     total: int,
     *     valid_count: int,
     *     error_count: int,
     *     valid_rows: list<array<string, string|null>>,
     *     error_rows: list<array{row: int, errors: list<string>, raw: array<string, string>}>,
     * }
     */
    public function previewImport(string $type, string $filePath): array
    {
        $this->assertValidType($type);

        $reader = new Reader;
        $reader->open($filePath);

        $headers = [];
        $validRows = [];
        $errorRows = [];
        $seenKeys = [];

        $existingKeys = $type === self::TYPE_STUDENTS
            ? Student::query()->pluck('nisn')->flip()->all()
            : Teacher::query()->whereNotNull('nip')->pluck('nip')->flip()->all();

        $rowIndex = 0;

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rowIndex++;
                $cells = array_map(
                    fn ($value): string => trim((string) ($value ?? '')),
                    $row->toArray(),
                );

                if ($rowIndex === 1) {
                    $headers = array_map(fn (string $h): string => strtolower($h), $cells);

                    continue;
                }

                if (implode('', $cells) === '') {
                    continue;
                }

                $mapped = [];
                foreach ($headers as $idx => $header) {
                    if ($header !== '') {
                        $mapped[$header] = $cells[$idx] ?? '';
                    }
                }

                [$normalized, $errors] = $type === self::TYPE_STUDENTS
                    ? $this->validateStudentRow($mapped, $existingKeys, $seenKeys)
                    : $this->validateTeacherRow($mapped, $existingKeys, $seenKeys);

                if ($errors !== []) {
                    $errorRows[] = [
                        'row' => $rowIndex,
                        'errors' => $errors,
                        'raw' => $mapped,
                    ];
                } else {
                    $validRows[] = $normalized;
                }
            }

            break; // First sheet only
        }

        $reader->close();

        return [
            'total' => count($validRows) + count($errorRows),
            'valid_count' => count($validRows),
            'error_count' => count($errorRows),
            'valid_rows' => $validRows,
            'error_rows' => $errorRows,
        ];
    }

    /**
     * @param  list<array<string, string|null>>  $rows
     */
    public function commitImport(string $type, array $rows): int
    {
        $this->assertValidType($type);

        $inserted = 0;

        foreach (array_chunk($rows, 100) as $chunk) {
            DB::transaction(function () use ($type, $chunk, &$inserted): void {
                foreach ($chunk as $row) {
                    if ($type === self::TYPE_STUDENTS) {
                        $nisn = trim((string) ($row['nisn'] ?? ''));
                        if ($nisn === '' || Student::query()->where('nisn', $nisn)->exists()) {
                            continue;
                        }

                        Student::query()->create([
                            'nisn' => $nisn,
                            'nism' => ($row['nism'] ?? '') !== '' ? $row['nism'] : null,
                            'nama' => (string) ($row['nama'] ?? ''),
                            'jenis_kelamin' => strtoupper((string) ($row['jenis_kelamin'] ?? 'L')) === 'P' ? 'P' : 'L',
                            'status' => in_array($row['status'] ?? 'aktif', ['aktif', 'lulus', 'pindah', 'nonaktif'], true)
                                ? (string) $row['status']
                                : 'aktif',
                        ]);
                        $inserted++;
                    } else {
                        $nip = ($row['nip'] ?? '') !== '' ? trim((string) $row['nip']) : null;
                        if ($nip !== null && Teacher::query()->where('nip', $nip)->exists()) {
                            continue;
                        }

                        Teacher::query()->create([
                            'nip' => $nip,
                            'nuptk' => ($row['nuptk'] ?? '') !== '' ? trim((string) $row['nuptk']) : null,
                            'nama' => (string) ($row['nama'] ?? ''),
                            'telepon' => ($row['telepon'] ?? '') !== '' ? trim((string) $row['telepon']) : null,
                            'status' => ($row['status'] ?? 'aktif') === 'nonaktif' ? 'nonaktif' : 'aktif',
                        ]);
                        $inserted++;
                    }
                }
            });
        }

        return $inserted;
    }

    /**
     * @param  array<string, string>  $row
     * @param  array<string, int>  $existingNisns
     * @param  array<string, bool>  $seenNisns
     * @return array{0: array<string, string|null>, 1: list<string>}
     */
    protected function validateStudentRow(array $row, array $existingNisns, array &$seenNisns): array
    {
        $errors = [];
        $nisn = $row['nisn'] ?? '';
        $nism = $row['nism'] ?? '';
        $nama = $row['nama'] ?? '';
        $jk = strtoupper($row['jenis_kelamin'] ?? '');
        $status = strtolower($row['status'] ?? 'aktif') ?: 'aktif';

        if ($nisn === '') {
            $errors[] = 'Kolom nisn wajib diisi.';
        } elseif (isset($existingNisns[$nisn])) {
            $errors[] = "NISN {$nisn} sudah terdaftar di database.";
        } elseif (isset($seenNisns[$nisn])) {
            $errors[] = "NISN {$nisn} duplikat di dalam file Excel.";
        }

        if ($nism !== '' && preg_match('/^\d{18}$/', $nism) !== 1) {
            $errors[] = 'Kolom nism harus 18 digit angka (atau kosongkan).';
        }

        if ($nama === '') {
            $errors[] = 'Kolom nama wajib diisi.';
        }

        if (! in_array($jk, ['L', 'P'], true)) {
            $errors[] = 'Kolom jenis_kelamin harus L atau P.';
        }

        if (! in_array($status, ['aktif', 'lulus', 'pindah', 'nonaktif'], true)) {
            $errors[] = 'Status harus salah satu dari: aktif, lulus, pindah, nonaktif.';
        }

        if ($errors === [] && $nisn !== '') {
            $seenNisns[$nisn] = true;
        }

        return [[
            'nisn' => $nisn,
            'nism' => $nism !== '' ? $nism : null,
            'nama' => $nama,
            'jenis_kelamin' => $jk,
            'status' => $status,
        ], $errors];
    }

    /**
     * @param  array<string, string>  $row
     * @param  array<string, int>  $existingNips
     * @param  array<string, bool>  $seenNips
     * @return array{0: array<string, string|null>, 1: list<string>}
     */
    protected function validateTeacherRow(array $row, array $existingNips, array &$seenNips): array
    {
        $errors = [];
        $nip = $row['nip'] ?? '';
        $nuptk = $row['nuptk'] ?? '';
        $nama = $row['nama'] ?? '';
        $telepon = $row['telepon'] ?? '';
        $status = strtolower($row['status'] ?? 'aktif') ?: 'aktif';

        if ($nism !== '' && preg_match('/^\d{18}$/', $nism) !== 1) {
            $errors[] = 'Kolom nism harus 18 digit angka (atau kosongkan).';
        }

        if ($nama === '') {
            $errors[] = 'Kolom nama wajib diisi.';
        }

        if ($nip !== '') {
            if (isset($existingNips[$nip])) {
                $errors[] = "NIP {$nip} sudah terdaftar di database.";
            } elseif (isset($seenNips[$nip])) {
                $errors[] = "NIP {$nip} duplikat di dalam file Excel.";
            }
        }

        if (! in_array($status, ['aktif', 'nonaktif'], true)) {
            $errors[] = 'Status harus aktif atau nonaktif.';
        }

        if ($errors === [] && $nip !== '') {
            $seenNips[$nip] = true;
        }

        return [[
            'nip' => $nip !== '' ? $nip : null,
            'nuptk' => $nuptk !== '' ? $nuptk : null,
            'nama' => $nama,
            'telepon' => $telepon !== '' ? $telepon : null,
            'status' => $status,
        ], $errors];
    }

    protected function assertValidType(string $type): void
    {
        if (! in_array($type, [self::TYPE_TEACHERS, self::TYPE_STUDENTS], true)) {
            throw new InvalidArgumentException("Tipe master Excel tidak valid: {$type}");
        }
    }

    protected function tempFilePath(string $prefix): string
    {
        $dir = storage_path('framework/cache/excel');
        File::ensureDirectoryExists($dir);

        return $dir.DIRECTORY_SEPARATOR.$prefix.'-'.uniqid().'.xlsx';
    }
}
