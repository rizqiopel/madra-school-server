<?php

namespace App\Services;

use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class TeachingAssignmentExcelService
{
    public function __construct(
        private readonly XlsxSheetReader $reader,
    ) {}

    public function buildTemplate(int $periodId): string
    {
        $path = $this->tempFilePath('template-tugas-mengajar');
        $writer = new Writer;
        $writer->openToFile($path);

        $writer->addRow(Row::fromValues([
            'kelas',
            'kode_mapel',
            'nama_mapel',
            'nip_guru',
            'nama_guru',
            'jtm',
            'catatan',
        ]));

        $sampleClass = SchoolClass::query()
            ->where('academic_period_id', $periodId)
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->first();
        $sampleSubject = Subject::query()->orderBy('nama')->first();
        $sampleTeacher = Teacher::query()->where('status', 'aktif')->orderBy('nama')->first();

        $writer->addRow(Row::fromValues([
            $sampleClass !== null ? $sampleClass->nama : '7A',
            $sampleSubject !== null ? $sampleSubject->kode : 'MTK',
            $sampleSubject !== null ? $sampleSubject->nama : 'Matematika',
            $sampleTeacher !== null ? ($sampleTeacher->nip ?? '') : '',
            $sampleTeacher !== null ? $sampleTeacher->nama : 'Contoh Guru, S.Pd.',
            '4',
            'Contoh baris (hapus atau ubah sebelum impor)',
        ]));

        $writer->close();

        return $path;
    }

    public function export(int $periodId): string
    {
        $path = $this->tempFilePath('export-tugas-mengajar');
        $writer = new Writer;
        $writer->openToFile($path);

        $writer->addRow(Row::fromValues([
            'kelas',
            'kode_mapel',
            'nama_mapel',
            'nip_guru',
            'nama_guru',
            'jtm',
            'catatan',
        ]));

        $assignments = TeachingAssignment::query()
            ->where('academic_period_id', $periodId)
            ->with([
                'schoolClass:id,nama',
                'subject:id,kode,nama',
                'teacher:id,nip,nama',
            ])
            ->orderBy('class_id')
            ->orderBy('subject_id')
            ->get();

        foreach ($assignments as $ta) {
            $writer->addRow(Row::fromValues([
                $ta->schoolClass->nama,
                $ta->subject->kode,
                $ta->subject->nama,
                $ta->teacher->nip ?? '',
                $ta->teacher->nama,
                (string) $ta->hours_per_week,
                $ta->notes ?? '',
            ]));
        }

        $writer->close();

        return $path;
    }

    /**
     * @return array{
     *     total: int,
     *     valid_count: int,
     *     error_count: int,
     *     valid_rows: list<array{
     *         class_id: int,
     *         class_name: string,
     *         subject_id: int,
     *         subject_code: string,
     *         subject_name: string,
     *         teacher_id: int,
     *         teacher_name: string,
     *         hours_per_week: int,
     *         notes: string|null,
     *         action: string
     *     }>,
     *     error_rows: list<array{row: int, errors: list<string>, raw: array<string, string>}>
     * }
     */
    public function previewImport(int $periodId, string $filePath): array
    {
        $sheets = $this->reader->readSheets($filePath);

        $classesByName = SchoolClass::query()
            ->where('academic_period_id', $periodId)
            ->get(['id', 'nama'])
            ->keyBy(fn (SchoolClass $c): string => mb_strtolower(trim($c->nama)));

        $subjects = Subject::query()->get(['id', 'kode', 'nama']);
        $subjectsByCode = $subjects->keyBy(fn (Subject $s): string => mb_strtolower(trim($s->kode)));
        $subjectsByName = $subjects->keyBy(fn (Subject $s): string => mb_strtolower(trim($s->nama)));

        $teachers = Teacher::query()->where('status', 'aktif')->get(['id', 'nip', 'nama']);
        $teachersByNip = $teachers
            ->filter(fn (Teacher $t): bool => $t->nip !== null && trim($t->nip) !== '')
            ->keyBy(fn (Teacher $t): string => mb_strtolower(trim((string) $t->nip)));
        $teachersByName = $teachers->keyBy(fn (Teacher $t): string => mb_strtolower(trim($t->nama)));

        $existingKeys = TeachingAssignment::query()
            ->where('academic_period_id', $periodId)
            ->get(['class_id', 'subject_id'])
            ->map(fn (TeachingAssignment $ta): string => "{$ta->class_id}:{$ta->subject_id}")
            ->flip()
            ->all();

        $seenInFile = [];
        $validRows = [];
        $errorRows = [];

        foreach ($sheets as $sheet) {
            $headers = [];
            $rowIndex = 0;

            foreach ($sheet['rows'] as $rowValues) {
                $rowIndex++;
                $cells = array_map(
                    fn ($value): string => trim(is_scalar($value) ? (string) $value : ''),
                    $rowValues,
                );

                if ($rowIndex === 1) {
                    $headers = array_map(
                        fn (string $h): string => preg_replace('/[^a-z0-9]+/', '_', mb_strtolower(trim($h))) ?? '',
                        $cells,
                    );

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

                $kelasRaw = $mapped['kelas'] ?? $mapped['rombel'] ?? '';
                $kodeMapelRaw = $mapped['kode_mapel'] ?? $mapped['kode'] ?? '';
                $namaMapelRaw = $mapped['nama_mapel'] ?? $mapped['mapel'] ?? $mapped['mata_pelajaran'] ?? '';
                $nipGuruRaw = $mapped['nip_guru'] ?? $mapped['nip'] ?? '';
                $namaGuruRaw = $mapped['nama_guru'] ?? $mapped['guru'] ?? '';
                $jtmRaw = $mapped['jtm'] ?? $mapped['jp'] ?? $mapped['jam_per_minggu'] ?? $mapped['hours_per_week'] ?? '';
                $notesRaw = $mapped['catatan'] ?? $mapped['notes'] ?? '';

                $errors = [];

                $class = $kelasRaw !== '' ? $classesByName->get(mb_strtolower($kelasRaw)) : null;
                if ($class === null) {
                    $errors[] = $kelasRaw === ''
                        ? 'Kolom kelas wajib diisi.'
                        : "Kelas \"{$kelasRaw}\" tidak ditemukan pada periode akademik ini.";
                }

                $subject = null;
                if ($kodeMapelRaw !== '') {
                    $subject = $subjectsByCode->get(mb_strtolower($kodeMapelRaw));
                }
                if ($subject === null && $namaMapelRaw !== '') {
                    $subject = $subjectsByName->get(mb_strtolower($namaMapelRaw));
                }
                if ($subject === null) {
                    $label = $kodeMapelRaw !== '' ? $kodeMapelRaw : $namaMapelRaw;
                    $errors[] = $label === ''
                        ? 'Kolom kode_mapel atau nama_mapel wajib diisi.'
                        : "Mata pelajaran \"{$label}\" tidak ditemukan di master mapel.";
                }

                $teacher = null;
                if ($nipGuruRaw !== '') {
                    $teacher = $teachersByNip->get(mb_strtolower($nipGuruRaw));
                }
                if ($teacher === null && $namaGuruRaw !== '') {
                    $teacher = $teachersByName->get(mb_strtolower($namaGuruRaw));
                }
                if ($teacher === null) {
                    $label = $namaGuruRaw !== '' ? $namaGuruRaw : $nipGuruRaw;
                    $errors[] = $label === ''
                        ? 'Kolom nip_guru atau nama_guru wajib diisi.'
                        : "Guru aktif \"{$label}\" tidak ditemukan.";
                }

                $hours = is_numeric($jtmRaw) ? (int) $jtmRaw : 0;
                if ($hours < 1 || $hours > 40) {
                    $errors[] = 'JTM harus berupa angka antara 1 sampai 40.';
                }

                if ($class !== null && $subject !== null) {
                    $pairKey = "{$class->id}:{$subject->id}";
                    if (isset($seenInFile[$pairKey])) {
                        $errors[] = "Duplikat kelas {$class->nama} & mapel {$subject->nama} di file Excel.";
                    } else {
                        $seenInFile[$pairKey] = true;
                    }
                }

                if ($errors !== []) {
                    $errorRows[] = [
                        'row' => $rowIndex,
                        'errors' => $errors,
                        'raw' => [
                            'kelas' => $kelasRaw,
                            'mapel' => $namaMapelRaw !== '' ? $namaMapelRaw : $kodeMapelRaw,
                            'guru' => $namaGuruRaw !== '' ? $namaGuruRaw : $nipGuruRaw,
                            'jtm' => $jtmRaw,
                        ],
                    ];

                    continue;
                }

                $pairKey = "{$class->id}:{$subject->id}";

                $validRows[] = [
                    'class_id' => $class->id,
                    'class_name' => $class->nama,
                    'subject_id' => $subject->id,
                    'subject_code' => $subject->kode,
                    'subject_name' => $subject->nama,
                    'teacher_id' => $teacher->id,
                    'teacher_name' => $teacher->nama,
                    'hours_per_week' => $hours,
                    'notes' => $notesRaw !== '' ? mb_substr($notesRaw, 0, 500) : null,
                    'action' => isset($existingKeys[$pairKey]) ? 'update' : 'create',
                ];
            }
        }

        return [
            'total' => count($validRows) + count($errorRows),
            'valid_count' => count($validRows),
            'error_count' => count($errorRows),
            'valid_rows' => $validRows,
            'error_rows' => $errorRows,
        ];
    }

    /**
     * @param  list<array{class_id: int, subject_id: int, teacher_id: int, hours_per_week: int, notes?: string|null}>  $rows
     * @return array{created: int, updated: int}
     */
    public function commitImport(int $periodId, array $rows): array
    {
        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($periodId, $rows, &$created, &$updated): void {
            foreach ($rows as $row) {
                $existing = TeachingAssignment::query()
                    ->where('academic_period_id', $periodId)
                    ->where('class_id', $row['class_id'])
                    ->where('subject_id', $row['subject_id'])
                    ->first();

                if ($existing !== null) {
                    $existing->update([
                        'teacher_id' => $row['teacher_id'],
                        'hours_per_week' => $row['hours_per_week'],
                        'notes' => $row['notes'] ?? null,
                    ]);
                    $updated++;
                } else {
                    TeachingAssignment::query()->create([
                        'academic_period_id' => $periodId,
                        'class_id' => $row['class_id'],
                        'subject_id' => $row['subject_id'],
                        'teacher_id' => $row['teacher_id'],
                        'hours_per_week' => $row['hours_per_week'],
                        'notes' => $row['notes'] ?? null,
                    ]);
                    $created++;
                }
            }
        });

        return [
            'created' => $created,
            'updated' => $updated,
        ];
    }

    private function tempFilePath(string $prefix): string
    {
        $dir = storage_path('app/private/temp');
        File::ensureDirectoryExists($dir);

        return $dir.DIRECTORY_SEPARATOR.$prefix.'-'.uniqid('', true).'.xlsx';
    }
}
