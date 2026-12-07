<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kuitansi {{ $payment->receipt_number }}</title>
    <style>
        @page { size: A5 landscape; margin: 10mm 14mm; }
        body { font-family: "Times New Roman", Times, serif; font-size: 10.5pt; color: #000; margin: 0; padding: 0; }
        h2.title { text-align: center; font-size: 12.5pt; margin: 4px 0 10px; text-transform: uppercase; text-decoration: underline; }
        table.details { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.details td { padding: 3px 4px; vertical-align: top; }
        .amount-box { border: 1.5px solid #000; padding: 6px 12px; font-size: 13pt; font-weight: bold; display: inline-block; background: #f9fafb; }
        table.sign { width: 100%; margin-top: 14px; border-collapse: collapse; }
        table.sign td { width: 50%; vertical-align: top; }
    </style>
</head>
<body>
    @include('pdf.partials.letterhead', ['letterhead' => $letterhead])

    <h2 class="title">Kuitansi Pembayaran</h2>

    <table class="details">
        <tr>
            <td style="width: 26%;">No. Kuitansi</td>
            <td style="width: 3%;">:</td>
            <td><strong>{{ $payment->receipt_number }}</strong></td>
            <td style="width: 22%;">Tanggal</td>
            <td style="width: 3%;">:</td>
            <td>{{ $dateFormatted }}</td>
        </tr>
        <tr>
            <td>Telah Terima Dari</td>
            <td>:</td>
            <td colspan="4"><strong>{{ $payment->student->nama }}</strong> ({{ $payment->student->nism ?: $payment->student->nisn }}{{ $payment->bill->schoolClass ? ' — Kelas '.$payment->bill->schoolClass->nama : '' }})</td>
        </tr>
        <tr>
            <td>Untuk Pembayaran</td>
            <td>:</td>
            <td colspan="4">{{ $payment->bill->title }} ({{ $payment->bill->bill_number }})</td>
        </tr>
        <tr>
            <td>Metode / Catatan</td>
            <td>:</td>
            <td colspan="4">{{ strtoupper($payment->method) }}{{ $payment->note ? ' — '.$payment->note : '' }}</td>
        </tr>
    </table>

    <table class="sign">
        <tr>
            <td>
                <div style="margin-bottom: 4px; font-size: 9pt;">Jumlah Dibayarkan:</div>
                <div class="amount-box">Rp {{ number_format($payment->amount, 0, ',', '.') }}</div>
                <div style="margin-top: 6px; font-size: 8.5pt; color: #333;">
                    Status Tagihan: <strong>{{ strtoupper($payment->bill->status) }}</strong>
                    @if($payment->bill->remainingAmount() > 0)
                        (Sisa: Rp {{ number_format($payment->bill->remainingAmount(), 0, ',', '.') }})
                    @endif
                </div>
            </td>
            <td style="text-align: center;">
                <div>Bendahara / Penerima,</div>
                <div style="height: 46px;"></div>
                <div><strong><u>{{ $payment->receiver->name ?? 'Bendahara Madrasah' }}</u></strong></div>
            </td>
        </tr>
    </table>
</body>
</html>
