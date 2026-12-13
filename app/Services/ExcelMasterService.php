<?php

namespace App\Services;

use App\Models\AcademicPeriod;
use App\Models\ClassEnrollment;
use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Carbon\Carbon;
use DateTimeInterface;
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

    public const TYPE_SUBJECTS = 'subjects';

    public function buildTemplate(string $type): string
    {
        $this->assertValidType($type);

        $path = $this->tempFilePath("template-{$type}");
        $writer = new Writer;
        $writer->openToFile($path);

        if ($type === self::TYPE_TEACHERS) {
            $writer->addRow(Row::fromValues([
                'nip',
                'nuptk',
                'nik',
                'nama',
                'jenis_kelamin',
                'tempat_lahir',
                'tanggal_lahir',
                'telepon',
                'email',
                'jenis_kepegawaian',
                'kategori_gtk',
                'jabatan',
                'status',
            ]));
            $writer->addRow(Row::fromValues([
                '198501012010011001',
                '1234567890123456',
                '3504010101850001',
                'Contoh Guru, S.Pd.',
                'L',
                'Jakarta',
                '1985-01-01',
                '081234567890',
                'guru@madrasah.local',
                'Non-ASN',
                'guru',
                'Wali Kelas',
                'aktif',
            ]));
        } elseif ($type === self::TYPE_SUBJECTS) {
            $writer->addRow(Row::fromValues(['kode', 'nama', 'kelompok', 'kkm']));
            $writer->addRow(Row::fromValues(['FIQ', 'Fikih', 'PAI & Bahasa Arab', '75']));
            $writer->addRow(Row::fromValues(['MTK', 'Matematika', 'Umum', '75']));
        } else {
            $writer->addRow(Row::fromValues([
                'nisn',
                'nism',
                'nik',
                'nama',
                'jenis_kelamin',
                'tempat_lahir',
                'tanggal_lahir',
                'alamat',
                'telepon',
                'rombel',
                'nama_ayah',
                'nama_ibu',
                'nama_wali',
                'status',
            ]));
            $writer->addRow(Row::fromValues([
                '0012345678',
                '',
                '3504010101120001',
                'Contoh Siswa',
                'L',
                'Jakarta',
                '2012-01-01',
                'Jl. Madrasah No. 1',
                '081234567891',
                'Kelas 7 - Kelas 7A',
                'Ahmad',
                'Siti',
                '',
                'aktif',
            ]));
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
            $writer->addRow(Row::fromValues([
                'nip',
                'nuptk',
                'nik',
                'nama',
                'jenis_kelamin',
                'tempat_lahir',
                'tanggal_lahir',
                'telepon',
                'email',
                'jenis_kepegawaian',
                'kategori_gtk',
                'jabatan',
                'status',
            ]));

            Teacher::query()->orderBy('nama')->chunk(200, function ($teachers) use ($writer): void {
                foreach ($teachers as $teacher) {
                    $writer->addRow(Row::fromValues([
                        $teacher->nip ?? '',
                        $teacher->nuptk ?? '',
                        $teacher->nik ?? '',
                        $teacher->nama,
                        $teacher->jenis_kelamin ?? '',
                        $teacher->tempat_lahir ?? '',
                        $teacher->tanggal_lahir?->format('Y-m-d') ?? '',
                        $teacher->telepon ?? '',
                        $teacher->email ?? '',
                        $teacher->jenis_kepegawaian ?? '',
                        $teacher->kategori_gtk ?? 'guru',
                        $teacher->jabatan ?? '',
                        $teacher->status,
                    ]));
                }
            });
        } elseif ($type === self::TYPE_SUBJECTS) {
            $writer->addRow(Row::fromValues(['kode', 'nama', 'kelompok', 'kkm']));

            Subject::query()->orderBy('kode')->chunk(200, function ($subjects) use ($writer): void {
                foreach ($subjects as $subject) {
                    $writer->addRow(Row::fromValues([
                        $subject->kode,
                        $subject->nama,
                        $subject->kelompok ?? '',
                        (string) $subject->kkm,
                    ]));
                }
            });
        } else {
            $activePeriodId = AcademicPeriod::query()
                ->where('is_active', true)
                ->value('id');

            $writer->addRow(Row::fromValues([
                'nisn',
                'nism',
                'nik',
                'nama',
                'jenis_kelamin',
                'tempat_lahir',
                'tanggal_lahir',
                'alamat',
                'telepon',
                'rombel',
                'nama_ayah',
                'nama_ibu',
                'nama_wali',
                'status',
            ]));

            Student::query()
                ->with(['guardians', 'enrollments.schoolClass'])
                ->orderBy('nama')
                ->chunk(200, function ($students) use ($writer, $activePeriodId): void {
                    foreach ($students as $student) {
                        $enrollment = $activePeriodId !== null
                            ? $student->enrollments->firstWhere('academic_period_id', $activePeriodId)
                            : $student->enrollments->first();
                        $rombel = $enrollment?->schoolClass
                            ? "{$enrollment->schoolClass->tingkat} - {$enrollment->schoolClass->nama}"
                            : '';

                        $ayah = $student->guardians->first(fn (Guardian $g): bool => strtolower((string) $g->pivot?->getAttribute('relationship')) === 'ayah')->full_name ?? '';
                        $ibu = $student->guardians->first(fn (Guardian $g): bool => strtolower((string) $g->pivot?->getAttribute('relationship')) === 'ibu')->full_name ?? '';
                        $wali = $student->guardians->first(fn (Guardian $g): bool => strtolower((string) $g->pivot?->getAttribute('relationship')) === 'wali')->full_name ?? '';

                        $writer->addRow(Row::fromValues([
                            $student->nisn,
                            $student->nism ?? '',
                            $student->nik ?? '',
                            $student->nama,
                            $student->jenis_kelamin,
                            $student->tempat_lahir ?? '',
                            $student->tanggal_lahir?->format('Y-m-d') ?? '',
                            $student->alamat ?? '',
                            $student->telepon ?? '',
                            $rombel,
                            $ayah,
                            $ibu,
                            $wali,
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
     *     sheets_read: int,
     *     detected_format: string,
     *     classes_detected: list<string>,
     *     valid_rows: list<array<string, string|null>>,
     *     error_rows: list<array{row: int, sheet: string, errors: list<string>, raw: array<string, string>}>,
     * }
     */
    public function previewImport(string $type, string $filePath): array
    {
        $this->assertValidType($type);

        $reader = new Reader;
        $reader->open($filePath);

        $validRows = [];
        $errorRows = [];
        $sheetsRead = 0;
        $detectedFormat = 'madra';
        $classesDetected = [];

        $existingState = match ($type) {
            self::TYPE_STUDENTS => [
                'nisns' => Student::withTrashed()->pluck('nisn')->flip()->all(),
                'niks' => Student::withTrashed()->whereNotNull('nik')->pluck('nik')->flip()->all(),
                'seen_nisns' => [],
                'seen_niks' => [],
            ],
            self::TYPE_SUBJECTS => [
                'kodes' => Subject::query()->pluck('kode')->map(fn (string $k): string => strtoupper($k))->flip()->all(),
                'seen_kodes' => [],
            ],
            default => [
                'nips' => Teacher::withTrashed()->whereNotNull('nip')->pluck('nip')->flip()->all(),
                'nuptks' => Teacher::withTrashed()->whereNotNull('nuptk')->pluck('nuptk')->flip()->all(),
                'niks' => Teacher::withTrashed()->whereNotNull('nik')->pluck('nik')->flip()->all(),
                'seen_nips' => [],
                'seen_nuptks' => [],
                'seen_niks' => [],
            ],
        };

        foreach ($reader->getSheetIterator() as $sheet) {
            $sheetName = trim($sheet->getName());
            $headers = [];
            $rowIndex = 0;
            $sheetHasRows = false;

            foreach ($sheet->getRowIterator() as $row) {
                $rowIndex++;
                $cells = array_map(
                    fn ($value): string => $this->stringifyCell($value),
                    $row->toArray(),
                );

                if ($rowIndex === 1) {
                    $headers = array_values(array_map(fn (string $h): string => $this->normalizeHeader($h), $cells));
                    if ($this->looksLikeEmisHeaders($headers)) {
                        $detectedFormat = 'emis';
                    }

                    continue;
                }

                if (implode('', $cells) === '') {
                    continue;
                }

                $sheetHasRows = true;
                $mapped = [];
                foreach ($headers as $idx => $header) {
                    if ($header !== '') {
                        $mapped[$header] = $cells[$idx] ?? '';
                    }
                }

                [$normalized, $errors] = match ($type) {
                    self::TYPE_STUDENTS => $this->validateStudentRow($mapped, $sheetName, $existingState),
                    self::TYPE_SUBJECTS => $this->validateSubjectRow($mapped, $existingState),
                    default => $this->validateTeacherRow($mapped, $sheetName, $existingState),
                };

                if ($errors !== []) {
                    $errorRows[] = [
                        'row' => $rowIndex,
                        'sheet' => $sheetName,
                        'errors' => $errors,
                        'raw' => $mapped,
                    ];
                } else {
                    if ($type === self::TYPE_STUDENTS && ! empty($normalized['class_nama'])) {
                        $classesDetected[$normalized['class_nama']] = true;
                    }
                    $validRows[] = $normalized;
                }
            }

            if ($sheetHasRows) {
                $sheetsRead++;
            }
        }

        $reader->close();

        return [
            'total' => count($validRows) + count($errorRows),
            'valid_count' => count($validRows),
            'error_count' => count($errorRows),
            'sheets_read' => $sheetsRead,
            'detected_format' => $detectedFormat,
            'classes_detected' => array_keys($classesDetected),
            'valid_rows' => $validRows,
            'error_rows' => $errorRows,
        ];
    }

    /**
     * @param  list<array<string, string|null>>  $rows
     */
    public function commitImport(string $type, array $rows): int
    {
        return $this->commitImportWithSummary($type, $rows)['inserted'];
    }

    /**
     * @param  list<array<string, string|null>>  $rows
     * @return array{inserted: int, classes_created: int, enrolled: int, guardians_linked: int}
     */
    public function commitImportWithSummary(string $type, array $rows): array
    {
        $this->assertValidType($type);

        $inserted = 0;
        $classesCreated = 0;
        $enrolled = 0;
        $guardiansLinked = 0;

        $activePeriod = $type === self::TYPE_STUDENTS
            ? (AcademicPeriod::query()->where('is_active', true)->first() ?? AcademicPeriod::query()->latest('id')->first())
            : null;

        /** @var array<string, SchoolClass> $classCache */
        $classCache = [];

        foreach (array_chunk($rows, 100) as $chunk) {
            DB::transaction(function () use ($type, $chunk, $activePeriod, &$classCache, &$inserted, &$classesCreated, &$enrolled, &$guardiansLinked): void {
                foreach ($chunk as $row) {
                    if ($type === self::TYPE_STUDENTS) {
                        $nisn = $this->cleanNumericId((string) ($row['nisn'] ?? ''));
                        if ($nisn === '' || Student::withTrashed()->where('nisn', $nisn)->exists()) {
                            continue;
                        }

                        $nik = $this->cleanNumericId((string) ($row['nik'] ?? ''));
                        if ($nik !== '' && Student::withTrashed()->where('nik', $nik)->exists()) {
                            $nik = '';
                        }

                        $student = Student::query()->create([
                            'nisn' => $nisn,
                            'nism' => $this->nullableTrim($row['nism'] ?? null),
                            'nik' => $nik !== '' ? $nik : null,
                            'nama' => trim((string) ($row['nama'] ?? '')),
                            'jenis_kelamin' => strtoupper((string) ($row['jenis_kelamin'] ?? 'L')) === 'P' ? 'P' : 'L',
                            'tempat_lahir' => $this->nullableTrim($row['tempat_lahir'] ?? null),
                            'tanggal_lahir' => $this->normalizeDate((string) ($row['tanggal_lahir'] ?? '')),
                            'alamat' => $this->nullableTrim($row['alamat'] ?? null),
                            'telepon' => $this->nullableTrim($this->cleanPhone((string) ($row['telepon'] ?? ''))),
                            'status' => in_array($row['status'] ?? 'aktif', ['aktif', 'lulus', 'mutasi', 'nonaktif'], true)
                                ? (string) $row['status']
                                : 'aktif',
                        ]);
                        $inserted++;

                        // Auto-create class & enroll into active academic period
                        $classNama = $this->nullableTrim($row['class_nama'] ?? null);
                        $classTingkat = $this->nullableTrim($row['class_tingkat'] ?? null);
                        if ($activePeriod !== null && $classNama !== null && $classTingkat !== null) {
                            $cacheKey = $activePeriod->id.'|'.strtolower($classNama);
                            if (! isset($classCache[$cacheKey])) {
                                $existingClass = SchoolClass::query()
                                    ->where('academic_period_id', $activePeriod->id)
                                    ->where('nama', $classNama)
                                    ->first();

                                if ($existingClass === null) {
                                    $existingClass = SchoolClass::query()->create([
                                        'academic_period_id' => $activePeriod->id,
                                        'nama' => $classNama,
                                        'tingkat' => $classTingkat,
                                    ]);
                                    $classesCreated++;
                                }

                                $classCache[$cacheKey] = $existingClass;
                            }

                            ClassEnrollment::query()->firstOrCreate(
                                [
                                    'student_id' => $student->id,
                                    'academic_period_id' => $activePeriod->id,
                                ],
                                [
                                    'class_id' => $classCache[$cacheKey]->id,
                                ],
                            );
                            $enrolled++;
                        }

                        // Auto-link guardians (Ayah, Ibu, Wali without duplicating Ayah/Ibu)
                        $guardiansLinked += $this->attachImportedGuardians(
                            $student,
                            $this->nullableTrim($row['nama_ayah'] ?? null),
                            $this->nullableTrim($row['nama_ibu'] ?? null),
                            $this->nullableTrim($row['nama_wali'] ?? null),
                        );
                    } elseif ($type === self::TYPE_SUBJECTS) {
                        $kode = strtoupper(trim((string) ($row['kode'] ?? '')));
                        if ($kode === '' || Subject::query()->where('kode', $kode)->exists()) {
                            continue;
                        }

                        Subject::query()->create([
                            'kode' => $kode,
                            'nama' => trim((string) ($row['nama'] ?? '')),
                            'kelompok' => $this->nullableTrim($row['kelompok'] ?? null),
                            'kkm' => max(0, min(100, (int) ($row['kkm'] ?? 75))),
                        ]);
                        $inserted++;
                    } else {
                        $nip = $this->cleanNumericId((string) ($row['nip'] ?? ''));
                        $nuptk = $this->cleanNumericId((string) ($row['nuptk'] ?? ''));
                        $nik = $this->cleanNumericId((string) ($row['nik'] ?? ''));

                        if ($nip !== '' && Teacher::withTrashed()->where('nip', $nip)->exists()) {
                            continue;
                        }
                        if ($nuptk !== '' && Teacher::withTrashed()->where('nuptk', $nuptk)->exists()) {
                            continue;
                        }
                        if ($nik !== '' && Teacher::withTrashed()->where('nik', $nik)->exists()) {
                            continue;
                        }

                        $kategoriGtk = ($row['kategori_gtk'] ?? 'guru') === 'tenaga_kependidikan'
                            ? 'tenaga_kependidikan'
                            : 'guru';

                        Teacher::query()->create([
                            'nip' => $nip !== '' ? $nip : null,
                            'nuptk' => $nuptk !== '' ? $nuptk : null,
                            'nik' => $nik !== '' ? $nik : null,
                            'nama' => trim((string) ($row['nama'] ?? '')),
                            'jenis_kelamin' => in_array(strtoupper((string) ($row['jenis_kelamin'] ?? '')), ['L', 'P'], true)
                                ? strtoupper((string) $row['jenis_kelamin'])
                                : null,
                            'tempat_lahir' => $this->nullableTrim($row['tempat_lahir'] ?? null),
                            'tanggal_lahir' => $this->normalizeDate((string) ($row['tanggal_lahir'] ?? '')),
                            'telepon' => $this->nullableTrim($this->cleanPhone((string) ($row['telepon'] ?? ''))),
                            'email' => $this->nullableTrim(strtolower((string) ($row['email'] ?? ''))),
                            'jenis_kepegawaian' => $this->nullableTrim($row['jenis_kepegawaian'] ?? null),
                            'kategori_gtk' => $kategoriGtk,
                            'jabatan' => $this->nullableTrim($row['jabatan'] ?? null),
                            'status' => in_array($row['status'] ?? 'aktif', ['aktif', 'pensiun', 'mutasi', 'nonaktif'], true)
                                ? (string) $row['status']
                                : 'aktif',
                        ]);
                        $inserted++;
                    }
                }
            });
        }

        return [
            'inserted' => $inserted,
            'classes_created' => $classesCreated,
            'enrolled' => $enrolled,
            'guardians_linked' => $guardiansLinked,
        ];
    }

    /**
     * @param  array<string, string>  $row
     * @param  array<string, array<string, mixed>>  $state
     * @return array{0: array<string, string|null>, 1: list<string>}
     */
    protected function validateStudentRow(array $row, string $sheetName, array &$state): array
    {
        $errors = [];
        $nisn = $this->cleanNumericId($this->pick($row, ['nisn']));
        $nism = $this->cleanNumericId($this->pick($row, ['nism']));
        $nik = $this->cleanNumericId($this->pick($row, ['nik']));
        $nama = trim($this->pick($row, ['nama', 'nama lengkap']));
        $jk = $this->normalizeGender($this->pick($row, ['jenis_kelamin', 'jenis kelamin', 'jk']));
        $tempatLahir = trim($this->pick($row, ['tempat_lahir', 'tempat lahir']));
        $tanggalLahirRaw = trim($this->pick($row, ['tanggal_lahir', 'tanggal lahir']));
        $tanggalLahir = $this->normalizeDate($tanggalLahirRaw);
        $alamat = trim($this->pick($row, ['alamat']));
        $telepon = $this->cleanPhone($this->pick($row, ['telepon', 'no telepon', 'nomor telepon', 'no hp', 'nomor handphone']));
        $rawStatus = trim($this->pick($row, ['status']));
        $status = $this->normalizeStudentStatus($rawStatus);
        $rawRombel = trim($this->pick($row, ['tingkat - rombel', 'rombel', 'kelas']));
        [$classTingkat, $classNama] = $this->parseRombel($rawRombel, $sheetName, $rawStatus);
        $namaAyah = trim($this->pick($row, ['nama ayah kandung', 'nama_ayah', 'nama ayah']));
        $namaIbu = trim($this->pick($row, ['nama ibu kandung', 'nama_ibu', 'nama ibu']));
        $namaWali = trim($this->pick($row, ['nama wali', 'nama_wali']));

        if ($nisn === '') {
            $errors[] = 'Kolom NISN wajib diisi.';
        } elseif (isset($state['nisns'][$nisn])) {
            $errors[] = "NISN {$nisn} sudah terdaftar di database.";
        } elseif (isset($state['seen_nisns'][$nisn])) {
            $errors[] = "NISN {$nisn} duplikat di dalam file Excel.";
        }

        if ($nism !== '' && preg_match('/^\d{18}$/', $nism) !== 1) {
            $errors[] = 'Kolom NISM harus 18 digit angka (atau kosongkan).';
        }

        if ($nik !== '') {
            if (preg_match('/^\d{16}$/', $nik) !== 1) {
                $errors[] = 'Kolom NIK harus 16 digit angka (atau kosongkan).';
            } elseif (isset($state['niks'][$nik])) {
                $errors[] = "NIK {$nik} sudah terdaftar di database.";
            } elseif (isset($state['seen_niks'][$nik])) {
                $errors[] = "NIK {$nik} duplikat di dalam file Excel.";
            }
        }

        if ($nama === '') {
            $errors[] = 'Kolom nama wajib diisi.';
        }

        if (! in_array($jk, ['L', 'P'], true)) {
            $errors[] = 'Kolom jenis kelamin harus L/P atau Laki-laki/Perempuan.';
        }

        if ($tanggalLahirRaw !== '' && $tanggalLahir === null) {
            $errors[] = "Format tanggal lahir tidak valid ({$tanggalLahirRaw}).";
        }

        if ($status === null) {
            $errors[] = 'Status harus salah satu dari: aktif, lulus, pindah, nonaktif.';
        }

        if ($errors === []) {
            if ($nisn !== '') {
                $state['seen_nisns'][$nisn] = true;
            }
            if ($nik !== '') {
                $state['seen_niks'][$nik] = true;
            }
        }

        return [[
            'nisn' => $nisn,
            'nism' => $nism !== '' ? $nism : null,
            'nik' => $nik !== '' ? $nik : null,
            'nama' => $nama,
            'jenis_kelamin' => $jk,
            'tempat_lahir' => $tempatLahir !== '' ? $tempatLahir : null,
            'tanggal_lahir' => $tanggalLahir,
            'alamat' => $alamat !== '' ? $alamat : null,
            'telepon' => $telepon !== '' ? $telepon : null,
            'class_tingkat' => $classTingkat,
            'class_nama' => $classNama,
            'nama_ayah' => $namaAyah !== '' ? $namaAyah : null,
            'nama_ibu' => $namaIbu !== '' ? $namaIbu : null,
            'nama_wali' => $namaWali !== '' ? $namaWali : null,
            'status' => $status ?? 'aktif',
        ], $errors];
    }

    /**
     * @param  array<string, string>  $row
     * @param  array<string, array<string, mixed>>  $state
     * @return array{0: array<string, string|null>, 1: list<string>}
     */
    protected function validateTeacherRow(array $row, string $sheetName, array &$state): array
    {
        $errors = [];
        $nip = $this->cleanNumericId($this->pick($row, ['nip']));
        $nuptk = $this->cleanNumericId($this->pick($row, ['nuptk']));
        $nik = $this->cleanNumericId($this->pick($row, ['nik']));
        $nama = trim($this->pick($row, ['nama', 'nama lengkap']));
        $jkRaw = trim($this->pick($row, ['jenis_kelamin', 'jenis kelamin', 'jk']));
        $jk = $jkRaw !== '' ? $this->normalizeGender($jkRaw) : '';
        $tempatLahir = trim($this->pick($row, ['tempat_lahir', 'tempat lahir']));
        $tanggalLahirRaw = trim($this->pick($row, ['tanggal_lahir', 'tanggal lahir']));
        $tanggalLahir = $this->normalizeDate($tanggalLahirRaw);
        $telepon = $this->cleanPhone($this->pick($row, ['telepon', 'nomor handphone', 'no telepon', 'no hp']));
        $email = strtolower(trim($this->pick($row, ['email'])));
        $jenisKepegawaian = $this->normalizeEmploymentStatus($this->pick($row, ['jenis_kepegawaian', 'status kepegawaian']));
        $kategoriGtk = $this->resolveKategoriGtk($this->pick($row, ['kategori_gtk', 'kategori gtk']), $sheetName);
        $jabatan = trim($this->pick($row, ['jabatan', 'tugas']));
        if ($jabatan === '') {
            $jabatan = $kategoriGtk === 'tenaga_kependidikan' ? 'Tenaga Kependidikan' : 'Guru';
        }
        $status = strtolower(trim($this->pick($row, ['status']))) ?: 'aktif';

        if ($nama === '') {
            $errors[] = 'Kolom nama wajib diisi.';
        }

        if ($nip !== '') {
            if (isset($state['nips'][$nip])) {
                $errors[] = "NIP {$nip} sudah terdaftar di database.";
            } elseif (isset($state['seen_nips'][$nip])) {
                $errors[] = "NIP {$nip} duplikat di dalam file Excel.";
            }
        }

        if ($nuptk !== '') {
            if (isset($state['nuptks'][$nuptk])) {
                $errors[] = "NUPTK {$nuptk} sudah terdaftar di database.";
            } elseif (isset($state['seen_nuptks'][$nuptk])) {
                $errors[] = "NUPTK {$nuptk} duplikat di dalam file Excel.";
            }
        }

        if ($nik !== '') {
            if (preg_match('/^\d{16}$/', $nik) !== 1) {
                $errors[] = 'Kolom NIK harus 16 digit angka (atau kosongkan).';
            } elseif (isset($state['niks'][$nik])) {
                $errors[] = "NIK {$nik} sudah terdaftar di database.";
            } elseif (isset($state['seen_niks'][$nik])) {
                $errors[] = "NIK {$nik} duplikat di dalam file Excel.";
            }
        }

        if ($jkRaw !== '' && ! in_array($jk, ['L', 'P'], true)) {
            $errors[] = 'Kolom jenis kelamin harus L/P atau Laki-laki/Perempuan.';
        }

        if ($tanggalLahirRaw !== '' && $tanggalLahir === null) {
            $errors[] = "Format tanggal lahir tidak valid ({$tanggalLahirRaw}).";
        }

        if (! in_array($status, ['aktif', 'pensiun', 'mutasi', 'nonaktif'], true)) {
            $errors[] = 'Status harus salah satu dari: aktif, pensiun, mutasi, nonaktif.';
        }

        if ($errors === []) {
            if ($nip !== '') {
                $state['seen_nips'][$nip] = true;
            }
            if ($nuptk !== '') {
                $state['seen_nuptks'][$nuptk] = true;
            }
            if ($nik !== '') {
                $state['seen_niks'][$nik] = true;
            }
        }

        return [[
            'nip' => $nip !== '' ? $nip : null,
            'nuptk' => $nuptk !== '' ? $nuptk : null,
            'nik' => $nik !== '' ? $nik : null,
            'nama' => $nama,
            'jenis_kelamin' => $jk !== '' ? $jk : null,
            'tempat_lahir' => $tempatLahir !== '' ? $tempatLahir : null,
            'tanggal_lahir' => $tanggalLahir,
            'telepon' => $telepon !== '' ? $telepon : null,
            'email' => $email !== '' ? $email : null,
            'jenis_kepegawaian' => $jenisKepegawaian,
            'kategori_gtk' => $kategoriGtk,
            'jabatan' => $jabatan,
            'status' => $status,
        ], $errors];
    }

    protected function attachImportedGuardians(Student $student, ?string $ayah, ?string $ibu, ?string $wali): int
    {
        $linked = 0;
        $hasPrimary = false;

        if ($ayah !== null) {
            $guardian = Guardian::query()->create([
                'full_name' => $ayah,
                'address' => $student->alamat,
            ]);
            $student->guardians()->attach($guardian->id, [
                'relationship' => 'Ayah',
                'is_primary' => true,
            ]);
            $hasPrimary = true;
            $linked++;
        }

        if ($ibu !== null) {
            $guardian = Guardian::query()->create([
                'full_name' => $ibu,
                'address' => $student->alamat,
            ]);
            $student->guardians()->attach($guardian->id, [
                'relationship' => 'Ibu',
                'is_primary' => ! $hasPrimary,
            ]);
            $hasPrimary = true;
            $linked++;
        }

        if (
            $wali !== null
            && ($ayah === null || mb_strtolower($wali) !== mb_strtolower($ayah))
            && ($ibu === null || mb_strtolower($wali) !== mb_strtolower($ibu))
        ) {
            $guardian = Guardian::query()->create([
                'full_name' => $wali,
                'address' => $student->alamat,
            ]);
            $student->guardians()->attach($guardian->id, [
                'relationship' => 'Wali',
                'is_primary' => ! $hasPrimary,
            ]);
            $linked++;
        }

        return $linked;
    }

    /**
     * @return array{0: string|null, 1: string|null}
     */
    protected function parseRombel(string $rawRombel, string $sheetName, string $rawStatus): array
    {
        $sheetLower = mb_strtolower($sheetName);
        $statusLower = mb_strtolower($rawStatus);

        if (
            str_contains($sheetLower, 'tanpa kelas')
            || str_contains($sheetLower, 'tanpa rombel')
            || str_contains($statusLower, 'tanpa rombel')
        ) {
            return [null, null];
        }

        $clean = trim($rawRombel);
        if ($clean === '' || $clean === '-') {
            return [null, null];
        }

        if (str_contains($clean, ' - ')) {
            [$tingkat, $namaKelas] = array_map('trim', explode(' - ', $clean, 2));
            if ($tingkat !== '' && $namaKelas !== '') {
                return [$tingkat, $namaKelas];
            }
        }

        // If value is only a grade level without rombel (e.g., "Kelas 8"), skip auto-enrollment
        if (preg_match('/^kelas\s+\d+$/i', $clean) === 1) {
            return [null, null];
        }

        // Fallback for compact format like "7A", "VIII-A", "10 IPA 1"
        if (preg_match('/^(Kelas\s+\d+|\d+|[IVX]+)/i', $clean, $matches) === 1) {
            return [trim($matches[1]), $clean];
        }

        return [$clean, $clean];
    }

    /**
     * @param  list<string>  $headers
     */
    protected function looksLikeEmisHeaders(array $headers): bool
    {
        return in_array('nama lengkap', $headers, true)
            || in_array('tingkat - rombel', $headers, true)
            || in_array('status kepegawaian', $headers, true)
            || in_array('nama ayah kandung', $headers, true);
    }

    protected function stringifyCell(mixed $value): string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return is_scalar($value) ? trim((string) $value) : '';
    }

    protected function normalizeHeader(string $header): string
    {
        $collapsed = preg_replace('/\s+/', ' ', trim($header)) ?? '';

        return mb_strtolower($collapsed);
    }

    /**
     * @param  array<string, string>  $row
     * @param  list<string>  $keys
     */
    protected function pick(array $row, array $keys): string
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row) && trim($row[$key]) !== '') {
                return $row[$key];
            }
        }

        return '';
    }

    protected function cleanNumericId(string $value): string
    {
        $clean = ltrim(trim($value), "'");
        if ($clean === '' || $clean === '-') {
            return '';
        }

        return preg_replace('/\s+/', '', $clean) ?? '';
    }

    protected function cleanPhone(string $value): string
    {
        $clean = ltrim(trim($value), "'");
        if ($clean === '' || $clean === '-' || $clean === '0') {
            return '';
        }

        return $clean;
    }

    protected function normalizeGender(string $value): string
    {
        return match (mb_strtolower(trim($value))) {
            'l', 'lk', 'laki-laki', 'laki laki', 'pria' => 'L',
            'p', 'pr', 'perempuan', 'wanita' => 'P',
            default => '',
        };
    }

    protected function normalizeDate(string $value): ?string
    {
        $clean = trim($value);
        if ($clean === '' || $clean === '-') {
            return null;
        }

        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d'] as $format) {
            try {
                $parsed = Carbon::createFromFormat($format, $clean);
                if ($parsed !== null && $parsed->format($format) === $clean) {
                    return $parsed->format('Y-m-d');
                }
            } catch (\Throwable) {
                // Try next format
            }
        }

        return null;
    }

    protected function normalizeStudentStatus(string $value): ?string
    {
        $clean = mb_strtolower(trim($value));

        return match (true) {
            $clean === '', $clean === 'aktif', str_starts_with($clean, 'aktif ') => 'aktif',
            $clean === 'pindah' => 'mutasi',
            in_array($clean, ['lulus', 'mutasi', 'nonaktif'], true) => $clean,
            default => null,
        };
    }

    protected function normalizeEmploymentStatus(string $value): ?string
    {
        $clean = trim($value);
        if ($clean === '' || $clean === '-') {
            return null;
        }

        return match (mb_strtolower($clean)) {
            'non pns', 'non-pns', 'non asn', 'non-asn' => 'Non-ASN',
            'pns' => 'PNS',
            'pppk', 'p3k' => 'PPPK',
            default => $clean,
        };
    }

    protected function resolveKategoriGtk(string $raw, string $sheetName): string
    {
        $clean = mb_strtolower(trim($raw));
        if ($clean === 'tenaga_kependidikan' || str_contains($clean, 'kependidikan') || $clean === 'tendik') {
            return 'tenaga_kependidikan';
        }
        if ($clean === 'guru') {
            return 'guru';
        }

        $sheetLower = mb_strtolower($sheetName);
        if (str_contains($sheetLower, 'kependidikan') || str_contains($sheetLower, 'tendik')) {
            return 'tenaga_kependidikan';
        }

        return 'guru';
    }

    protected function nullableTrim(?string $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed !== '' && $trimmed !== '-' ? $trimmed : null;
    }

    /**
     * @param  array<string, string>  $row
     * @param  array<string, array<string, mixed>>  $state
     * @return array{0: array<string, string|null>, 1: list<string>}
     */
    protected function validateSubjectRow(array $row, array &$state): array
    {
        $errors = [];
        $kode = strtoupper(trim($this->pick($row, ['kode', 'kode mapel', 'kode_mapel'])));
        $nama = trim($this->pick($row, ['nama', 'nama mapel', 'nama mata pelajaran', 'mata pelajaran']));
        $kelompok = trim($this->pick($row, ['kelompok', 'kategori']));
        $kkmRaw = trim($this->pick($row, ['kkm']));
        $kkm = $kkmRaw === '' ? '75' : $kkmRaw;

        if ($kode === '') {
            $errors[] = 'Kolom kode wajib diisi.';
        } elseif (isset($state['kodes'][$kode])) {
            $errors[] = "Kode mapel {$kode} sudah terdaftar di database.";
        } elseif (isset($state['seen_kodes'][$kode])) {
            $errors[] = "Kode mapel {$kode} duplikat di dalam file Excel.";
        }

        if ($nama === '') {
            $errors[] = 'Kolom nama mata pelajaran wajib diisi.';
        }

        if (! ctype_digit($kkm) || (int) $kkm < 0 || (int) $kkm > 100) {
            $errors[] = 'Kolom KKM harus berupa angka 0 sampai 100.';
        }

        if ($errors === [] && $kode !== '') {
            $state['seen_kodes'][$kode] = true;
        }

        return [[
            'kode' => $kode,
            'nama' => $nama,
            'kelompok' => $kelompok !== '' ? $kelompok : null,
            'kkm' => $kkm,
        ], $errors];
    }

    protected function assertValidType(string $type): void
    {
        if (! in_array($type, [self::TYPE_TEACHERS, self::TYPE_STUDENTS, self::TYPE_SUBJECTS], true)) {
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
