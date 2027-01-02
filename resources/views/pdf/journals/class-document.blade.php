<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Administrasi Kelas — {{ $schoolClass->nama }}</title>
    <style>
        @page { margin: 12mm 10mm; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 8.5pt; color: #111827; line-height: 1.3; }
        .page-break { page-break-after: always; }
        .doc-header { border-bottom: 2px solid #111827; padding-bottom: 5px; margin-bottom: 8px; }
        .doc-header h2 { margin: 0 0 2px; font-size: 11.5pt; text-transform: uppercase; }
        .doc-header p { margin: 0; font-size: 8.2pt; color: #4b5563; }
        .meta-bar { width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 8.5pt; }
        .meta-bar td { padding: 2px 4px; }
        table.grid { width: 100%; border-collapse: collapse; font-size: 7.5pt; }
        table.grid th, table.grid td { border: 1px solid #374151; padding: 3px 3px; }
        table.grid th { background-color: #f3f4f6; text-align: center; font-weight: bold; }
        .text-center { text-align: center; }
        .sign-grid { width: 100%; margin-top: 14px; border-collapse: collapse; font-size: 8.5pt; }
        .sign-grid td { width: 50%; vertical-align: top; }
        .sign-space { height: 42px; }
    </style>
</head>
<body>
@php
    $showJournal = in_array($section, ['class_journal', 'class_bundle'], true);
    $showAttendance = in_array($section, ['class_attendance', 'class_bundle'], true);
    $schoolName = $school?->nama_sekolah ?? 'Madrasah';
    $periodLabel = $period->tahun_ajaran . ' — Semester ' . ucfirst((string) $period->semester);
@endphp

@if($showJournal)
    <div class="{{ $section === 'class_bundle' ? 'page-break' : '' }}">
        <div class="doc-header">
            <h2>Buku Jurnal Kelas Harian</h2>
            <p>{{ $schoolName }} — {{ $periodLabel }}</p>
        </div>
        <table class="meta-bar">
            <tr>
                <td><strong>Kelas / Rombel:</strong> Kelas {{ $schoolClass->tingkat }} / {{ $schoolClass->nama }}</td>
                <td><strong>Wali Kelas:</strong> {{ $schoolClass->waliKelas?->nama ?? '—' }}</td>
                <td><strong>Jumlah Siswa:</strong> {{ $students->count() }} siswa</td>
            </tr>
        </table>
        <table class="grid" style="font-size: 8.2pt;">
            <thead>
                <tr>
                    <th style="width: 24px;">No</th>
                    <th style="width: 68px;">Tanggal</th>
                    <th style="width: 44px;">Jam Ke</th>
                    <th style="width: 110px;">Mata Pelajaran</th>
                    <th style="width: 110px;">Nama Guru</th>
                    <th>Materi / Kegiatan</th>
                    <th style="width: 48px;">Guru Hadir</th>
                    <th style="width: 115px;">Siswa Tidak Hadir</th>
                    <th style="width: 46px;">Paraf</th>
                </tr>
            </thead>
            <tbody>
                @foreach($journals as $idx => $entry)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="text-center">{{ $entry->journal_date?->format('d/m/Y') }}</td>
                        <td class="text-center">{{ $entry->jam_ke }}</td>
                        <td>{{ $entry->subject?->nama ?? '—' }}</td>
                        <td>{{ $entry->teacher?->nama ?? '—' }}</td>
                        <td>{{ $entry->topic }}</td>
                        <td class="text-center">{{ $entry->teacher_present ? 'Ya' : 'Tidak' }}</td>
                        <td>{{ $entry->absent_students ?? '—' }}</td>
                        <td>&nbsp;</td>
                    </tr>
                @endforeach
                @php $blankRows = max(12 - $journals->count(), 6); @endphp
                @for($b = 1; $b <= $blankRows; $b++)
                    <tr>
                        <td class="text-center">{{ $journals->count() + $b }}</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td style="height: 18px;">&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                    </tr>
                @endfor
            </tbody>
        </table>

        <table class="sign-grid">
            <tr>
                <td>
                    Mengetahui,<br>Kepala Madrasah
                    <div class="sign-space"></div>
                    <strong>{{ $school?->nama_kepala_madrasah ?: ($school?->headmaster?->nama ?? '____________________') }}</strong>
                </td>
                <td style="padding-left: 60px;">
                    {{ $printedDate }}<br>Wali Kelas {{ $schoolClass->nama }}
                    <div class="sign-space"></div>
                    <strong>{{ $schoolClass->waliKelas?->nama ?? '____________________' }}</strong>
                </td>
            </tr>
        </table>
    </div>
@endif

@if($showAttendance)
    <div>
        <div class="doc-header">
            <h2>Daftar Absensi Siswa — Bulan {{ $monthLabel }}</h2>
            <p>{{ $schoolName }} — {{ $periodLabel }}</p>
        </div>
        <table class="meta-bar">
            <tr>
                <td><strong>Kelas / Rombel:</strong> Kelas {{ $schoolClass->tingkat }} / {{ $schoolClass->nama }}</td>
                <td><strong>Wali Kelas:</strong> {{ $schoolClass->waliKelas?->nama ?? '—' }}</td>
                <td><strong>Keterangan:</strong> H=Hadir, T=Terlambat, S=Sakit, I=Izin, A=Alpa</td>
            </tr>
        </table>
        <table class="grid">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 20px;">No</th>
                    <th rowspan="2" style="width: 120px;">Nama Siswa</th>
                    <th rowspan="2" style="width: 18px;">L/P</th>
                    <th colspan="{{ $daysInMonth }}">Tanggal ({{ $monthLabel }})</th>
                    <th colspan="4">Jumlah</th>
                </tr>
                <tr>
                    @for($d = 1; $d <= $daysInMonth; $d++)
                        <th style="width: 14px;">{{ $d }}</th>
                    @endfor
                    <th style="width: 18px;">H</th>
                    <th style="width: 18px;">S</th>
                    <th style="width: 18px;">I</th>
                    <th style="width: 18px;">A</th>
                </tr>
            </thead>
            <tbody>
                @forelse($students as $index => $student)
                    @php
                        $sid = $student->id;
                        $hadirCount = ($summaryMap[$sid]['H'] ?? 0) + ($summaryMap[$sid]['T'] ?? 0);
                    @endphp
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td>{{ $student->nama }}</td>
                        <td class="text-center">{{ $student->jenis_kelamin }}</td>
                        @for($d = 1; $d <= $daysInMonth; $d++)
                            <td class="text-center">{{ $attendanceMap[$sid][$d] ?? '' }}</td>
                        @endfor
                        <td class="text-center">{{ $hadirCount > 0 ? $hadirCount : '' }}</td>
                        <td class="text-center">{{ $summaryMap[$sid]['S'] ?? '' }}</td>
                        <td class="text-center">{{ $summaryMap[$sid]['I'] ?? '' }}</td>
                        <td class="text-center">{{ $summaryMap[$sid]['A'] ?? '' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $daysInMonth + 7 }}" class="text-center">Belum ada siswa terdaftar di rombel ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <table class="sign-grid">
            <tr>
                <td>
                    Mengetahui,<br>Kepala Madrasah
                    <div class="sign-space"></div>
                    <strong>{{ $school?->nama_kepala_madrasah ?: ($school?->headmaster?->nama ?? '____________________') }}</strong>
                </td>
                <td style="padding-left: 60px;">
                    {{ $printedDate }}<br>Wali Kelas {{ $schoolClass->nama }}
                    <div class="sign-space"></div>
                    <strong>{{ $schoolClass->waliKelas?->nama ?? '____________________' }}</strong>
                </td>
            </tr>
        </table>
    </div>
@endif
</body>
</html>
