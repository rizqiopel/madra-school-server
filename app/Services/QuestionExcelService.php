<?php

namespace App\Services;

use App\Models\Question;
use App\Models\QuestionBank;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;

class QuestionExcelService
{
    public function generateTemplateXlsx(): string
    {
        $dir = storage_path('app/private/exports');
        File::ensureDirectoryExists($dir);
        $path = $dir.'/template_soal_cbt_'.uniqid().'.xlsx';

        $writer = new Writer;
        $writer->openToFile($path);

        $writer->addRow(Row::fromValues([
            'Tipe (PG/BS/ESAI)',
            'Pertanyaan',
            'Opsi A',
            'Opsi B',
            'Opsi C',
            'Opsi D',
            'Opsi E',
            'Kunci Jawaban',
            'Bobot',
        ]));

        $writer->addRow(Row::fromValues([
            'PG',
            'Berapakah jumlah rukun Islam?',
            '3',
            '4',
            '5',
            '6',
            '',
            'C',
            2,
        ]));

        $writer->addRow(Row::fromValues([
            'BS',
            'Shalat Subuh terdiri dari 2 rakaat.',
            '',
            '',
            '',
            '',
            '',
            'BENAR',
            2,
        ]));

        $writer->addRow(Row::fromValues([
            'ESAI',
            'Sebutkan 3 hikmah melaksanakan shalat berjamaah!',
            '',
            '',
            '',
            '',
            '',
            'Mempererat ukhuwah, melatih disiplin, pahala berlipat 27 derajat.',
            10,
        ]));

        $writer->close();

        return $path;
    }

    /**
     * @return array{imported: int, skipped: int}
     */
    public function importFromXlsx(QuestionBank $bank, string $filePath): array
    {
        $reader = new Reader;
        $reader->open($filePath);

        $rowsToInsert = [];
        $skipped = 0;
        $maxOrder = (int) (Question::query()->where('question_bank_id', $bank->id)->max('order_index') ?? 0);

        foreach ($reader->getSheetIterator() as $sheet) {
            $rowIndex = 0;
            foreach ($sheet->getRowIterator() as $row) {
                $rowIndex++;
                if ($rowIndex === 1) {
                    continue;
                }

                $cells = $row->toArray();
                $rawType = strtoupper($this->cellToString($cells[0] ?? 'PG'));
                $questionText = $this->cellToString($cells[1] ?? '');

                if ($questionText === '') {
                    $skipped++;

                    continue;
                }

                $type = match ($rawType) {
                    'BS', 'TRUE_FALSE', 'BENAR_SALAH' => 'true_false',
                    'ESAI', 'ESSAY', 'URAIAN' => 'essay',
                    default => 'multiple_choice',
                };

                $options = null;
                $correctAnswer = $this->cellToString($cells[7] ?? '');

                if ($type === 'multiple_choice') {
                    $optionKeys = ['A' => 2, 'B' => 3, 'C' => 4, 'D' => 5, 'E' => 6];
                    $parsedOptions = [];
                    foreach ($optionKeys as $key => $colIdx) {
                        $val = $this->cellToString($cells[$colIdx] ?? '');
                        if ($val !== '') {
                            $parsedOptions[] = ['key' => $key, 'text' => $val];
                        }
                    }
                    if (count($parsedOptions) < 2) {
                        $skipped++;

                        continue;
                    }
                    $options = $parsedOptions;
                    $correctAnswer = strtoupper($correctAnswer);
                } elseif ($type === 'true_false') {
                    $options = [
                        ['key' => 'true', 'text' => 'Benar'],
                        ['key' => 'false', 'text' => 'Salah'],
                    ];
                    $upperAns = strtoupper($correctAnswer);
                    $correctAnswer = in_array($upperAns, ['TRUE', 'BENAR', 'B', '1'], true) ? 'true' : 'false';
                }

                $points = max(1, (int) $this->cellToString($cells[8] ?? '1'));
                $maxOrder++;

                $rowsToInsert[] = [
                    'question_bank_id' => $bank->id,
                    'type' => $type,
                    'question_text' => $questionText,
                    'options_json' => $options,
                    'correct_answer' => $correctAnswer !== '' ? $correctAnswer : null,
                    'points' => $points,
                    'order_index' => $maxOrder,
                ];
            }
            break; // First sheet only
        }

        $reader->close();

        foreach (array_chunk($rowsToInsert, 100) as $chunk) {
            DB::transaction(function () use ($chunk): void {
                foreach ($chunk as $item) {
                    Question::query()->create($item);
                }
            });
        }

        return [
            'imported' => count($rowsToInsert),
            'skipped' => $skipped,
        ];
    }

    private function cellToString(mixed $value): string
    {
        if (is_scalar($value)) {
            return trim((string) $value);
        }

        return '';
    }
}
