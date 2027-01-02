<?php

namespace App\Services;

use App\Models\OutgoingLetter;
use App\Models\SchoolProfile;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Dompdf\Dompdf;
use Dompdf\Options;

class LetterPdfService
{
    public function __construct(
        private readonly LetterheadService $letterhead,
        private readonly LetterTemplateService $templateService,
        private readonly LetterNumberingService $numbering,
    ) {}

    public function renderOutgoingLetterHtml(OutgoingLetter $letter): string
    {
        $letter->loadMissing(['classification', 'template']);
        $school = SchoolProfile::current();
        $school?->loadMissing('headmaster');

        $qrDataUri = $this->generateVerificationQr($letter, $school);

        $isCenteredTitle = str_contains($letter->body_html, 'SURAT KETERANGAN')
            || str_contains($letter->body_html, 'SURAT TUGAS');

        $standard = $this->numbering->letterStandard();
        $paperSize = $this->numbering->paperSize();
        $meta = is_array($letter->metadata_json) ? $letter->metadata_json : [];

        return view('pdf.outgoing-letter', [
            'letter' => $letter,
            'school' => $school,
            'letterhead' => $this->letterhead->getConfig($school),
            'letterDateFormatted' => $this->templateService->formatIndonesianDate($letter->letter_date),
            'cityName' => $this->resolveCityName($school),
            'qrDataUri' => $qrDataUri,
            'isCenteredTitle' => $isCenteredTitle,
            'signers' => $this->resolveSigners($letter, $school),
            'letterNature' => $this->resolveLetterNature($letter),
            'letterStandard' => $standard,
            'paperSize' => $paperSize,
            'attachmentLabel' => is_string($meta['attachment_label'] ?? null) && trim($meta['attachment_label']) !== ''
                ? trim($meta['attachment_label'])
                : '-',
        ])->render();
    }

    public function renderOutgoingLetterPdf(OutgoingLetter $letter): string
    {
        $html = $this->renderOutgoingLetterHtml($letter);
        $standard = $this->numbering->letterStandard();
        $paperSize = $this->numbering->paperSize();

        $options = new Options;
        $options->set('defaultFont', $standard === 'pma_2026' ? 'Helvetica' : 'Times-Roman');
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');

        if ($paperSize === 'F4') {
            $dompdf->setPaper([0, 0, 609.45, 935.43], 'portrait');
        } else {
            $dompdf->setPaper('A4', 'portrait');
        }

        $dompdf->render();

        return (string) $dompdf->output();
    }

    /**
     * @return list<array{prefix: string, title: string, name: string, nip: string}>
     */
    public function resolveSigners(OutgoingLetter $letter, ?SchoolProfile $school = null): array
    {
        $meta = is_array($letter->metadata_json) ? $letter->metadata_json : [];

        return $this->normalizeSignerList(
            rawSigners: $meta['signers'] ?? null,
            fallbackName: $letter->signed_by_name,
            fallbackNip: $letter->signed_by_nip,
            fallbackTitle: $letter->signed_by_title,
            school: $school,
        );
    }

    /**
     * @return list<array{prefix: string, title: string, name: string, nip: string}>
     */
    public function normalizeSignerList(
        mixed $rawSigners,
        ?string $fallbackName,
        ?string $fallbackNip,
        ?string $fallbackTitle,
        ?SchoolProfile $school = null,
    ): array {
        $resolved = [];

        if (is_array($rawSigners)) {
            foreach ($rawSigners as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $prefix = trim((string) ($item['prefix'] ?? ''));
                $title = trim((string) ($item['title'] ?? ''));
                $name = trim((string) ($item['name'] ?? ''));
                $nip = trim((string) ($item['nip'] ?? ''));

                if ($name === '' && $title === '') {
                    continue;
                }

                $resolved[] = [
                    'prefix' => $prefix,
                    'title' => $title !== '' ? $title : 'Kepala Madrasah',
                    'name' => $name !== '' ? $name : 'Kepala Madrasah',
                    'nip' => $nip,
                ];

                if (count($resolved) >= 4) {
                    break;
                }
            }
        }

        if ($resolved !== []) {
            return $resolved;
        }

        return [[
            'prefix' => '',
            'title' => trim((string) ($fallbackTitle ?: 'Kepala Madrasah')),
            'name' => trim((string) ($fallbackName ?: ($school?->headmaster->nama ?? $school->nama_kepala_madrasah ?? 'Kepala Madrasah'))),
            'nip' => trim((string) ($fallbackNip ?: ($school?->headmaster->nip ?? ''))),
        ]];
    }

    private function resolveLetterNature(OutgoingLetter $letter): string
    {
        $meta = is_array($letter->metadata_json) ? $letter->metadata_json : [];

        if (isset($meta['sifat_label']) && is_string($meta['sifat_label']) && trim($meta['sifat_label']) !== '') {
            return trim($meta['sifat_label']);
        }

        if (isset($meta['sifat_code']) && is_string($meta['sifat_code'])) {
            return $this->numbering->natureLabel($meta['sifat_code']);
        }

        return 'Biasa';
    }

    private function generateVerificationQr(OutgoingLetter $letter, ?SchoolProfile $school): ?string
    {
        if ($letter->letter_number === null && $letter->verification_token === null) {
            return null;
        }

        $payload = implode('|', [
            'MADRA',
            $school->nsm ?? $school->npsn ?? 'MADRASAH',
            $letter->letter_number ?? 'DRAFT',
            $letter->letter_date->format('Y-m-d'),
            substr((string) ($letter->verification_token ?? ''), 0, 12),
        ]);

        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => true,
            'scale' => 3,
            'quietzoneSize' => 1,
        ]);

        $output = (new QRCode($options))->render($payload);

        return is_string($output) ? $output : null;
    }

    private function resolveCityName(?SchoolProfile $school): string
    {
        if ($school === null) {
            return 'Indonesia';
        }

        $city = trim((string) ($school->kabupaten ?? ''));
        if ($city === '') {
            return 'Indonesia';
        }

        return preg_replace('/^(Kab\.|Kabupaten|Kota)\s+/i', '', $city) ?: $city;
    }
}
