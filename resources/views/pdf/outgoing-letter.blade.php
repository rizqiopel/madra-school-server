@php
    $isPma2026 = ($letterStandard ?? 'pma_2026') === 'pma_2026';
    $isF4 = ($paperSize ?? 'A4') === 'F4';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $letter->subject }}</title>
    <style>
        @page {
            size: {{ $isF4 ? '215mm 330mm' : 'A4 portrait' }};
            margin: {{ $isPma2026 ? '16mm 20mm 28mm 25mm' : '16mm 20mm 28mm 22mm' }};
        }
        body {
            font-family: {!! $isPma2026 ? 'Arial, Helvetica, sans-serif' : '"Times New Roman", Times, serif' !!};
            font-size: {{ $isPma2026 ? '11pt' : '11.5pt' }};
            line-height: 1.45;
            color: #000;
            margin: 0;
            padding: 0;
        }
        .meta-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .meta-table td {
            vertical-align: top;
            padding: 1.5px 0;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .recipient-block {
            margin: 8px 0 14px;
        }
        .body-content p {
            margin: 0 0 9px;
            text-align: justify;
        }
        .signature-section {
            margin-top: 24px;
            page-break-inside: avoid;
        }
        .signature-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
        }
        .signature-table td {
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .page-footer {
            position: fixed;
            left: 0;
            right: 0;
            bottom: -19mm;
            border-top: 0.5pt solid #cbd5e1;
            padding-top: 4px;
        }
        .footer-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
        }
        .footer-qr-cell {
            width: 48px;
            vertical-align: middle;
        }
        .footer-info-cell {
            vertical-align: middle;
            font-size: 7.5pt;
            line-height: 1.35;
            color: #4b5563;
            padding-left: 6px;
        }
        .draft-watermark {
            position: fixed;
            top: 42%;
            left: 18%;
            font-size: 64pt;
            color: rgba(200, 0, 0, 0.14);
            transform: rotate(-30deg);
            font-weight: bold;
            z-index: -1;
        }
    </style>
</head>
<body>
    @if($letter->status === 'draft')
        <div class="draft-watermark">DRAFT</div>
    @endif

    @if($qrDataUri)
        <div class="page-footer">
            <table class="footer-table">
                <tr>
                    <td class="footer-qr-cell">
                        <img src="{{ $qrDataUri }}" alt="QR Verifikasi" style="width: 42px; height: 42px; display: block;">
                    </td>
                    <td class="footer-info-cell">
                        <div><strong>Verifikasi Dokumen Digital</strong></div>
                        <div>Dokumen resmi dicetak melalui sistem administrasi {{ $school?->nama_sekolah ?? 'Madrasah' }} (MADRA). Pindai kode QR untuk memverifikasi keaslian dokumen.</div>
                    </td>
                </tr>
            </table>
        </div>
    @endif

    @include('pdf.partials.letterhead', ['letterhead' => $letterhead])

    @if(!$isCenteredTitle)
        <table class="meta-table">
            <tr>
                <td style="width: 12%;">Nomor</td>
                <td style="width: 3%;">:</td>
                <td style="width: 53%; padding-right: 8px;">{{ $letter->letter_number ?? '(Belum Diterbitkan / Draft)' }}</td>
                <td style="width: 32%; text-align: right;">{{ $cityName }}, {{ $letterDateFormatted }}</td>
            </tr>
            <tr>
                <td>Sifat</td>
                <td>:</td>
                <td colspan="2">{{ $letterNature ?? 'Biasa' }}</td>
            </tr>
            @if($isPma2026)
                <tr>
                    <td>Lampiran</td>
                    <td>:</td>
                    <td colspan="2">{{ $attachmentLabel ?? '-' }}</td>
                </tr>
            @endif
            <tr>
                <td>Hal</td>
                <td>:</td>
                <td colspan="2"><strong>{{ $letter->subject }}</strong></td>
            </tr>
        </table>

        <div class="recipient-block">
            @if($isPma2026)
                Yth. <strong>{{ $letter->recipient }}</strong><br>
                di Tempat
            @else
                Kepada Yth.<br>
                <strong>{{ $letter->recipient }}</strong><br>
                di Tempat
            @endif
        </div>
    @endif

    <div class="body-content">
        {!! $letter->body_html !!}
    </div>

    @php
        $signerCount = count($signers);
        $signatureRows = [];

        if ($signerCount === 1) {
            $signatureRows[] = [
                'marginTop' => 0,
                'cells' => [
                    ['empty' => true, 'style' => 'width: 52%;'],
                    [
                        'empty' => false,
                        'style' => 'width: 48%; text-align: left; padding-left: 16px;',
                        'signer' => $signers[0],
                        'showDate' => $isCenteredTitle,
                        'reservePrefix' => false,
                    ],
                ],
            ];
        } else {
            $pairList = $signerCount === 3 ? [$signers[0], $signers[1]] : $signers;
            foreach (array_chunk($pairList, 2) as $rowIndex => $pair) {
                $left = $pair[0];
                $right = $pair[1];
                $hasPrefix = ($left['prefix'] !== '') || ($right['prefix'] !== '');
                $signatureRows[] = [
                    'marginTop' => $rowIndex > 0 ? 18 : 0,
                    'cells' => [
                        [
                            'empty' => false,
                            'style' => 'width: 50%; text-align: left; padding-right: 16px;',
                            'signer' => $left,
                            'showDate' => false,
                            'reservePrefix' => $hasPrefix,
                        ],
                        [
                            'empty' => false,
                            'style' => 'width: 50%; text-align: left; padding-left: 16px;',
                            'signer' => $right,
                            'showDate' => false,
                            'reservePrefix' => $hasPrefix,
                        ],
                    ],
                ];
            }

            if ($signerCount === 3) {
                $signatureRows[] = [
                    'marginTop' => 18,
                    'cells' => [
                        ['empty' => true, 'style' => 'width: 22%;'],
                        [
                            'empty' => false,
                            'style' => 'width: 56%; text-align: center;',
                            'signer' => $signers[2],
                            'showDate' => false,
                            'reservePrefix' => false,
                        ],
                        ['empty' => true, 'style' => 'width: 22%;'],
                    ],
                ];
            }
        }
    @endphp

    <div class="signature-section">
        @if($isCenteredTitle && $signerCount > 1)
            <table class="signature-table" style="margin-bottom: 4px;">
                <tr>
                    <td style="width: 50%;"></td>
                    <td style="width: 50%; text-align: left; padding-left: 16px;">{{ $cityName }}, {{ $letterDateFormatted }}</td>
                </tr>
            </table>
        @endif

        @foreach($signatureRows as $row)
            <table class="signature-table" @if($row['marginTop'] > 0) style="margin-top: {{ $row['marginTop'] }}px;" @endif>
                <tr>
                    @foreach($row['cells'] as $cell)
                        @if($cell['empty'])
                            <td style="{{ $cell['style'] }}"></td>
                        @else
                            @php($signer = $cell['signer'])
                            <td style="{{ $cell['style'] }}">
                                @if($cell['showDate'])
                                    <div>{{ $cityName }}, {{ $letterDateFormatted }}</div>
                                @endif
                                @if($signer['prefix'] !== '' || $cell['reservePrefix'])
                                    <div>{!! $signer['prefix'] !== '' ? e($signer['prefix']) : '&nbsp;' !!}</div>
                                @endif
                                <div>{{ rtrim($signer['title'], ',') }},</div>
                                <div style="height: 58px;"></div>
                                <div><strong><u>{{ $signer['name'] }}</u></strong></div>
                                @if($signer['nip'] !== '' && $signer['nip'] !== '-')
                                    <div>NIP. {{ $signer['nip'] }}</div>
                                @endif
                            </td>
                        @endif
                    @endforeach
                </tr>
            </table>
        @endforeach
    </div>
</body>
</html>
