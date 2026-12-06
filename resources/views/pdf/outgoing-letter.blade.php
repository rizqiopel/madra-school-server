<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $letter->subject }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 16mm 20mm 18mm 22mm;
        }
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 11.5pt;
            line-height: 1.45;
            color: #000;
            margin: 0;
            padding: 0;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .meta-table td {
            vertical-align: top;
            padding: 1.5px 0;
        }
        .recipient-block {
            margin: 8px 0 14px;
        }
        .body-content p {
            margin: 0 0 9px;
            text-align: justify;
        }
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 26px;
            page-break-inside: avoid;
        }
        .signature-table td {
            vertical-align: bottom;
        }
        .qr-box {
            font-size: 7.5pt;
            color: #444;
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

    @include('pdf.partials.letterhead', ['letterhead' => $letterhead])

    @if(!$isCenteredTitle)
        <table class="meta-table">
            <tr>
                <td style="width: 78px;">Nomor</td>
                <td style="width: 12px;">:</td>
                <td>{{ $letter->letter_number ?? '(Belum Diterbitkan / Draft)' }}</td>
                <td style="text-align: right; width: 200px;">{{ $cityName }}, {{ $letterDateFormatted }}</td>
            </tr>
            <tr>
                <td>Sifat</td>
                <td>:</td>
                <td colspan="2">Biasa</td>
            </tr>
            <tr>
                <td>Hal</td>
                <td>:</td>
                <td colspan="2"><strong>{{ $letter->subject }}</strong></td>
            </tr>
        </table>

        <div class="recipient-block">
            Kepada Yth.<br>
            <strong>{{ $letter->recipient }}</strong><br>
            di Tempat
        </div>
    @endif

    <div class="body-content">
        {!! $letter->body_html !!}
    </div>

    <table class="signature-table">
        <tr>
            <td style="width: 52%;">
                @if($qrDataUri)
                    <div class="qr-box">
                        <img src="{{ $qrDataUri }}" alt="QR Verifikasi" style="width: 64px; height: 64px; display: block; margin-bottom: 3px;">
                        <div>Dokumen dicetak melalui MADRA</div>
                        @if($letter->letter_number)
                            <div>No: {{ $letter->letter_number }}</div>
                        @endif
                    </div>
                @endif
            </td>
            <td style="width: 48%; text-align: left; padding-left: 24px;">
                @if($isCenteredTitle)
                    <div>{{ $cityName }}, {{ $letterDateFormatted }}</div>
                @endif
                <div>{{ $letter->signed_by_title ?: 'Kepala Madrasah' }},</div>
                <div style="height: 62px;"></div>
                <div><strong><u>{{ $letter->signed_by_name ?: ($school?->headmaster?->nama ?? $school?->nama_kepala_madrasah ?? 'Kepala Madrasah') }}</u></strong></div>
                @php
                    $nip = $letter->signed_by_nip ?: $school?->headmaster?->nip;
                @endphp
                @if($nip && $nip !== '-')
                    <div>NIP. {{ $nip }}</div>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
