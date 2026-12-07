<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rapor — {{ $student->nama }}</title>
    <style>
        @page { size: A4 portrait; margin: 14mm 16mm; }
        body { font-family: "Times New Roman", Times, serif; font-size: 10.5pt; color: #000; margin: 0; padding: 0; }
        h2.title { text-align: center; font-size: 13pt; margin: 4px 0 12px; text-transform: uppercase; letter-spacing: 0.5px; }
        table.info { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 10pt; }
        table.info td { padding: 2px 4px; vertical-align: top; }
        table.grades { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 9.5pt; }
        table.grades th, table.grades td { border: 1px solid #000; padding: 5px 6px; vertical-align: top; }
        table.grades th { background: #f3f4f6; text-align: center; }
        .center { text-align: center; }
        .section-title { font-weight: bold; margin: 10px 0 4px; font-size: 10.5pt; }
        .box { border: 1px solid #000; padding: 6px 8px; min-height: 36px; margin-bottom: 10px; font-size: 9.5pt; }
        table.sign { width: 100%; margin-top: 22px; border-collapse: collapse; page-break-inside: avoid; font-size: 10pt; }
        table.sign td { width: 33.33%; text-align: center; vertical-align: top; padding: 0 6px; }
    </style>
</head>
<body>
    @include('pdf.partials.letterhead', ['letterhead' => $letterhead])

    <h2 class="title">Laporan Hasil Belajar Peserta Didik (Rapor)</h2>

    <table class="info">
        <tr>
            <td style="width: 18%;">Nama Peserta Didik</td>
            <td style="width: 2%;">:</td>
            <td style="width: 34%;"><strong>{{ $student->nama }}</strong></td>
            <td style="width: 18%;">Kelas / Rombel</td>
            <td style="width: 2%;">:</td>
            <td>{{ $schoolClass->nama ?? '-' }}</td>
        </tr>
        <tr>
            <td>NISM / NISN</td>
            <td>:</td>
            <td>{{ $student->nism ?: '-' }} / {{ $student->nisn }}</td>
            <td>Semester</td>
            <td>:</td>
            <td>{{ $period->semester }}</td>
        </tr>
        <tr>
            <td>Madrasah</td>
            <td>:</td>
            <td>{{ $school->nama_sekolah ?? '-' }}</td>
            <td>Tahun Pelajaran</td>
            <td>:</td>
            <td>{{ $period->tahun_ajaran }}</td>
        </tr>
    </table>

    <div class="section-title">A. Capaian Hasil Belajar</div>
    <table class="grades">
        <thead>
            <tr>
                <th style="width: 6%;">No</th>
                <th style="width: 28%;">Mata Pelajaran</th>
                <th style="width: 8%;">KKM</th>
                <th style="width: 10%;">Nilai Akhir</th>
                <th style="width: 9%;">Predikat</th>
                <th>Deskripsi Capaian Kompetensi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($grades as $idx => $g)
                <tr>
                    <td class="center">{{ $idx + 1 }}</td>
                    <td>{{ $g->subject->nama }}</td>
                    <td class="center">{{ $g->subject->kkm }}</td>
                    <td class="center"><strong>{{ number_format($g->final_grade, 1) }}</strong></td>
                    <td class="center"><strong>{{ $g->predicate }}</strong></td>
                    <td>{{ $g->competency_note ?: 'Menunjukkan penguasaan kompetensi dengan ' . ($g->predicate === 'A' ? 'sangat baik' : ($g->predicate === 'B' ? 'baik' : ($g->predicate === 'C' ? 'cukup' : 'perlu bimbingan'))) . '.' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="center" style="font-style: italic; color: #555;">Belum ada nilai tercatat pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">B. Sikap, Ekstrakurikuler &amp; Ketidakhadiran</div>
    <table class="grades">
        <tr>
            <td style="width: 34%;"><strong>Predikat Sikap:</strong> {{ $note->attitude_predicate ?? 'Baik' }}</td>
            <td style="width: 22%;">Sakit: <strong>{{ $attendanceSummary['sakit'] }}</strong> hari</td>
            <td style="width: 22%;">Izin: <strong>{{ $attendanceSummary['izin'] }}</strong> hari</td>
            <td style="width: 22%;">Tanpa Keterangan: <strong>{{ $attendanceSummary['alpa'] }}</strong> hari</td>
        </tr>
    </table>

    @if($note && is_array($note->extracurricular_json) && count($note->extracurricular_json) > 0)
        <table class="grades">
            <thead>
                <tr>
                    <th style="width: 8%;">No</th>
                    <th>Kegiatan Ekstrakurikuler</th>
                    <th style="width: 25%;">Predikat</th>
                </tr>
            </thead>
            <tbody>
                @foreach($note->extracurricular_json as $i => $eks)
                    <tr>
                        <td class="center">{{ $i + 1 }}</td>
                        <td>{{ $eks['name'] ?? '-' }}</td>
                        <td class="center">{{ $eks['predicate'] ?? 'Baik' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="section-title">C. Catatan Wali Kelas</div>
    <div class="box">
        {{ $note->homeroom_note ?? 'Terus tingkatkan semangat belajar, kedisiplinan, dan akhlakul karimah.' }}
    </div>

    @if($note && $note->promotion_status !== 'belum_ditentukan')
        <div class="box" style="min-height: auto;">
            <strong>Keputusan:</strong>
            {{ match($note->promotion_status) {
                'naik_kelas' => 'Berdasarkan pencapaian kompetensi, peserta didik dinyatakan NAIK KELAS.',
                'lulus' => 'Berdasarkan pencapaian kompetensi, peserta didik dinyatakan LULUS.',
                'tinggal_kelas' => 'Berdasarkan pencapaian kompetensi, peserta didik dinyatakan TINGGAL KELAS.',
                default => '-',
            } }}
        </div>
    @endif

    <table class="sign">
        <tr>
            <td>
                Mengetahui,<br>Orang Tua / Wali
                <div style="height: 55px;"></div>
                <strong>( _____________________ )</strong>
            </td>
            <td>
                Mengetahui,<br>Kepala Madrasah
                <div style="height: 55px;"></div>
                <strong><u>{{ $school?->headmaster?->nama ?? $school?->nama_kepala_madrasah ?? 'Kepala Madrasah' }}</u></strong>
                @if($school?->headmaster?->nip)
                    <div>NIP. {{ $school->headmaster->nip }}</div>
                @endif
            </td>
            <td>
                {{ $printedDate }}<br>Wali Kelas
                <div style="height: 55px;"></div>
                <strong><u>{{ $schoolClass?->waliKelas?->nama ?? 'Wali Kelas' }}</u></strong>
                @if($schoolClass?->waliKelas?->nip)
                    <div>NIP. {{ $schoolClass->waliKelas->nip }}</div>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
