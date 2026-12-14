<?php

namespace App\Services;

use DateTimeImmutable;
use OpenSpout\Reader\XLSX\Reader;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Reads multi-sheet XLSX workbooks with OpenSpout when ext-xmlreader is available,
 * and falls back to a pure ZipArchive + SimpleXML reader for runtimes without
 * XMLReader (such as NativePHP Desktop's bundled Windows PHP binary).
 */
class XlsxSheetReader
{
    /**
     * Built-in Excel date/time number format IDs.
     *
     * @var list<int>
     */
    private const BUILTIN_DATE_NUM_FMTS = [
        14, 15, 16, 17, 18, 19, 20, 21, 22, 45, 46, 47,
    ];

    /**
     * Read all sheets and rows from an XLSX file.
     *
     * @return list<array{name: string, rows: list<list<mixed>>}>
     */
    public function readSheets(string $filePath, bool $forceFallback = false): array
    {
        if (! $forceFallback && class_exists(\XMLReader::class)) {
            return $this->readWithOpenSpout($filePath);
        }

        return $this->readWithZipXml($filePath);
    }

    /**
     * @return list<array{name: string, rows: list<list<mixed>>}>
     */
    protected function readWithOpenSpout(string $filePath): array
    {
        $reader = new Reader;
        $reader->open($filePath);

        $sheets = [];

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $rows = [];
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = array_values($row->toArray());
                }

                $sheets[] = [
                    'name' => trim($sheet->getName()),
                    'rows' => $rows,
                ];
            }
        } finally {
            $reader->close();
        }

        return $sheets;
    }

    /**
     * @return list<array{name: string, rows: list<list<mixed>>}>
     */
    protected function readWithZipXml(string $filePath): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZipArchive tidak tersedia untuk membaca file Excel.');
        }

        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('File Excel (.xlsx) tidak dapat dibuka atau rusak.');
        }

        try {
            $sharedStrings = $this->parseSharedStrings($zip);
            $dateStyleIndices = $this->parseDateStyleIndices($zip);
            $sheetEntries = $this->resolveSheetEntries($zip);

            $sheets = [];
            foreach ($sheetEntries as $entry) {
                $xmlContent = $zip->getFromName($entry['path']);
                if (! is_string($xmlContent) || $xmlContent === '') {
                    continue;
                }

                $sheets[] = [
                    'name' => $entry['name'],
                    'rows' => $this->parseWorksheetRows($xmlContent, $sharedStrings, $dateStyleIndices),
                ];
            }

            return $sheets;
        } finally {
            $zip->close();
        }
    }

    /**
     * @return list<string>
     */
    protected function parseSharedStrings(ZipArchive $zip): array
    {
        $content = $zip->getFromName('xl/sharedStrings.xml');
        if (! is_string($content) || $content === '') {
            return [];
        }

        $xml = $this->loadXml($content);
        if (! $xml instanceof SimpleXMLElement) {
            return [];
        }

        $strings = [];
        $children = $xml->children();
        foreach ($children as $si) {
            if ($si->getName() !== 'si') {
                continue;
            }

            if (isset($si->t)) {
                $strings[] = (string) $si->t;

                continue;
            }

            $parts = [];
            foreach ($si->r as $run) {
                if (isset($run->t)) {
                    $parts[] = (string) $run->t;
                }
            }

            $strings[] = implode('', $parts);
        }

        return $strings;
    }

    /**
     * @return array<int, true>
     */
    protected function parseDateStyleIndices(ZipArchive $zip): array
    {
        $content = $zip->getFromName('xl/styles.xml');
        if (! is_string($content) || $content === '') {
            return [];
        }

        $xml = $this->loadXml($content);
        if (! $xml instanceof SimpleXMLElement) {
            return [];
        }

        $customDateNumFmts = [];
        if (isset($xml->numFmts)) {
            foreach ($xml->numFmts->numFmt as $numFmt) {
                $id = (int) ($numFmt['numFmtId'] ?? 0);
                $code = strtolower((string) ($numFmt['formatCode'] ?? ''));
                $cleaned = (string) preg_replace('/"[^"]*"|\[[^\]]*\]/', '', $code);

                if (preg_match('/[ymd]/', $cleaned) === 1) {
                    $customDateNumFmts[$id] = true;
                }
            }
        }

        $dateStyleIndices = [];
        if (isset($xml->cellXfs)) {
            $index = 0;
            foreach ($xml->cellXfs->xf as $xf) {
                $numFmtId = (int) ($xf['numFmtId'] ?? 0);
                if (
                    in_array($numFmtId, self::BUILTIN_DATE_NUM_FMTS, true)
                    || isset($customDateNumFmts[$numFmtId])
                ) {
                    $dateStyleIndices[$index] = true;
                }
                $index++;
            }
        }

        return $dateStyleIndices;
    }

    /**
     * @return list<array{name: string, path: string}>
     */
    protected function resolveSheetEntries(ZipArchive $zip): array
    {
        $workbookContent = $zip->getFromName('xl/workbook.xml');
        if (! is_string($workbookContent) || $workbookContent === '') {
            return [];
        }

        $workbookXml = $this->loadXml($workbookContent);
        if (! $workbookXml instanceof SimpleXMLElement) {
            return [];
        }

        $relMap = [];
        $relsContent = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if (is_string($relsContent) && $relsContent !== '') {
            $relsXml = $this->loadXml($relsContent);
            if ($relsXml instanceof SimpleXMLElement) {
                foreach ($relsXml->Relationship as $rel) {
                    $id = (string) ($rel['Id'] ?? '');
                    $target = (string) ($rel['Target'] ?? '');
                    if ($id !== '' && $target !== '') {
                        $normalized = ltrim($target, '/');
                        if (! str_starts_with($normalized, 'xl/')) {
                            $normalized = 'xl/'.ltrim($normalized, './');
                        }
                        $relMap[$id] = $normalized;
                    }
                }
            }
        }

        $entries = [];
        if (isset($workbookXml->sheets)) {
            $fallbackIndex = 1;
            foreach ($workbookXml->sheets->sheet as $sheet) {
                $name = trim((string) ($sheet['name'] ?? "Sheet{$fallbackIndex}"));
                $rAttrs = $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $relId = $rAttrs !== null ? (string) ($rAttrs['id'] ?? '') : '';
                $path = $relMap[$relId] ?? "xl/worksheets/sheet{$fallbackIndex}.xml";

                $entries[] = [
                    'name' => $name,
                    'path' => $path,
                ];
                $fallbackIndex++;
            }
        }

        return $entries;
    }

    /**
     * @param  list<string>  $sharedStrings
     * @param  array<int, true>  $dateStyleIndices
     * @return list<list<mixed>>
     */
    protected function parseWorksheetRows(
        string $xmlContent,
        array $sharedStrings,
        array $dateStyleIndices,
    ): array {
        $xml = $this->loadXml($xmlContent);
        if (! $xml instanceof SimpleXMLElement || ! isset($xml->sheetData)) {
            return [];
        }

        $rows = [];

        foreach ($xml->sheetData->row as $rowElement) {
            $cellsByIndex = [];
            $nextColIndex = 0;

            foreach ($rowElement->c as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                $colIndex = $ref !== '' ? $this->columnIndexFromReference($ref) : $nextColIndex;
                $nextColIndex = $colIndex + 1;

                $cellsByIndex[$colIndex] = $this->extractCellValue($cell, $sharedStrings, $dateStyleIndices);
            }

            if ($cellsByIndex === []) {
                $rows[] = [];

                continue;
            }

            $maxCol = max(array_keys($cellsByIndex));
            $rowValues = [];
            for ($i = 0; $i <= $maxCol; $i++) {
                $rowValues[] = $cellsByIndex[$i] ?? '';
            }

            $rows[] = $rowValues;
        }

        return $rows;
    }

    /**
     * @param  list<string>  $sharedStrings
     * @param  array<int, true>  $dateStyleIndices
     */
    protected function extractCellValue(
        SimpleXMLElement $cell,
        array $sharedStrings,
        array $dateStyleIndices,
    ): mixed {
        $type = (string) ($cell['t'] ?? '');

        if ($type === 's') {
            $idx = (int) ((string) ($cell->v ?? -1));

            return $sharedStrings[$idx] ?? '';
        }

        if ($type === 'inlineStr') {
            if (isset($cell->is->t)) {
                return (string) $cell->is->t;
            }

            $parts = [];
            if (isset($cell->is->r)) {
                foreach ($cell->is->r as $run) {
                    if (isset($run->t)) {
                        $parts[] = (string) $run->t;
                    }
                }
            }

            return implode('', $parts);
        }

        if ($type === 'str' || $type === 'e') {
            return (string) ($cell->v ?? '');
        }

        if ($type === 'b') {
            return ((string) ($cell->v ?? '0')) === '1';
        }

        $raw = isset($cell->v) ? (string) $cell->v : '';
        if ($raw === '') {
            return '';
        }

        $styleIdx = isset($cell['s']) ? (int) $cell['s'] : -1;
        if ($styleIdx >= 0 && isset($dateStyleIndices[$styleIdx]) && is_numeric($raw)) {
            $serial = (float) $raw;
            if ($serial > 0 && $serial < 2958466) {
                $unixTimestamp = (int) round(($serial - 25569) * 86400);

                return (new DateTimeImmutable)->setTimestamp($unixTimestamp);
            }
        }

        return $raw;
    }

    protected function columnIndexFromReference(string $cellRef): int
    {
        if (preg_match('/^([A-Z]+)/i', $cellRef, $matches) !== 1) {
            return 0;
        }

        $letters = strtoupper($matches[1]);
        $index = 0;
        $length = strlen($letters);
        for ($i = 0; $i < $length; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }

    protected function loadXml(string $xmlContent): ?SimpleXMLElement
    {
        $previous = libxml_use_internal_errors(true);

        try {
            $xml = simplexml_load_string($xmlContent);

            return $xml instanceof SimpleXMLElement ? $xml : null;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
