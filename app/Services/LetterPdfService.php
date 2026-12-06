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
    ) {}

    public function renderOutgoingLetterPdf(OutgoingLetter $letter): string
    {
        $letter->loadMissing(['classification', 'template']);
        $school = SchoolProfile::current();
        $school?->loadMissing('headmaster');

        $qrDataUri = $this->generateVerificationQr($letter, $school);

        $isCenteredTitle = str_contains($letter->body_html, 'SURAT KETERANGAN')
            || str_contains($letter->body_html, 'SURAT TUGAS');

        $html = view('pdf.outgoing-letter', [
            'letter' => $letter,
            'school' => $school,
            'letterhead' => $this->letterhead->getConfig($school),
            'letterDateFormatted' => $this->templateService->formatIndonesianDate($letter->letter_date),
            'cityName' => $this->resolveCityName($school),
            'qrDataUri' => $qrDataUri,
            'isCenteredTitle' => $isCenteredTitle,
        ])->render();

        $options = new Options;
        $options->set('defaultFont', 'Times-Roman');
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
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
