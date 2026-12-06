<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Lembar Disposisi — {{ $letter->agenda_number }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm 18mm;
        }
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 11pt;
            color: #000;
            margin: 0;
            padding: 16px;
            background: #fff;
        }
        .sheet {
            max-width: 760px;
            margin: 0 auto;
        }
        .no-print {
            text-align: right;
            margin-bottom: 12px;
        }
        .no-print button {
            padding: 8px 16px;
            font-family: sans-serif;
            font-size: 13px;
            background: #065f46;
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
        @media print {
            body { padding: 0; }
            .no-print { display: none; }
        }
        h2.title {
            text-align: center;
            font-size: 13pt;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin: 6px 0 12px;
            text-decoration: underline;
        }
        table.meta, table.disp {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        table.meta td, table.disp th, table.disp td {
            border: 1px solid #000;
            padding: 6px 8px;
            vertical-align: top;
        }
        table.disp th {
            background: #f3f4f6;
            text-align: left;
            font-size: 10pt;
        }
        .label {
            font-weight: bold;
            width: 24%;
            background: #f9fafb;
        }
        .footer-sign {
            margin-top: 24px;
            width: 100%;
        }
        .footer-sign td {
            width: 50%;
            vertical-align: top;
        }
    </style>
</head>
<body>
<div class="sheet">
    <div class="no-print">
        <button type="button" onclick="window.print()">Cetak Lembar Disposisi</button>
    </div>

    @include('pdf.partials.letterhead', ['letterhead' => $letterhead])

    <h2 class="title">Lembar Disposisi</h2>

    <table class="meta">
        <tr>
            <td class="label">No. Agenda</td>
            <td><strong>{{ $letter->agenda_number }}</strong></td>
            <td class="label">Tanggal Terima</td>
            <td>{{ $receivedDateFormatted }}</td>
        </tr>
        <tr>
            <td class="label">No. Surat Asal</td>
            <td>{{ $letter->letter_number }}</td>
            <td class="label">Tanggal Surat</td>
            <td>{{ $letterDateFormatted }}</td>
        </tr>
        <tr>
            <td class="label">Asal / Pengirim</td>
            <td colspan="3">{{ $letter->sender }}</td>
        </tr>
        <tr>
            <td class="label">Perihal</td>
            <td colspan="3"><strong>{{ $letter->subject }}</strong></td>
        </tr>
        <tr>
            <td class="label">Sifat / Klasifikasi</td>
            <td>{{ strtoupper($letter->urgency) }}</td>
            <td class="label">Kode Klasifikasi</td>
            <td>{{ $letter->classification ? $letter->classification->code.' — '.$letter->classification->name : '-' }}</td>
        </tr>
        @if($letter->summary)
            <tr>
                <td class="label">Ringkasan Isi</td>
                <td colspan="3">{{ $letter->summary }}</td>
            </tr>
        @endif
    </table>

    <table class="disp">
        <thead>
            <tr>
                <th style="width: 22%;">Diteruskan Kepada</th>
                <th style="width: 38%;">Instruksi / Catatan Disposisi</th>
                <th style="width: 14%;">Batas Waktu</th>
                <th style="width: 26%;">Status & Tindak Lanjut</th>
            </tr>
        </thead>
        <tbody>
            @forelse($letter->dispositions as $disp)
                <tr>
                    <td>
                        <strong>{{ $disp->recipient?->name ?? '-' }}</strong><br>
                        <small>Dari: {{ $disp->sender?->name ?? '-' }}</small>
                    </td>
                    <td>{{ $disp->instruction }}</td>
                    <td>{{ $disp->due_date ? $disp->due_date->format('d/m/Y') : '-' }}</td>
                    <td>
                        {{ match($disp->status) { 'completed' => 'Selesai', 'in_progress' => 'Diproses', default => 'Menunggu' } }}
                        @if($disp->completion_note)
                            <div style="margin-top: 4px; font-size: 9.5pt;">{{ $disp->completion_note }}</div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" style="height: 80px; color: #555; font-style: italic;">
                        Belum ada disposisi tercatat. (Area catatan tulis tangan Kepala Madrasah)
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="footer-sign">
        <tr>
            <td style="font-size: 9pt; color: #444;">
                Dicetak melalui MADRA pada {{ $printedAt }}
            </td>
            <td style="text-align: center;">
                <div>Kepala Madrasah,</div>
                <div style="height: 60px;"></div>
                <div><strong><u>{{ $school?->headmaster?->nama ?? $school?->nama_kepala_madrasah ?? 'Kepala Madrasah' }}</u></strong></div>
                @if($school?->headmaster?->nip)
                    <div>NIP. {{ $school->headmaster->nip }}</div>
                @endif
            </td>
        </tr>
    </table>
</div>
</body>
</html>
