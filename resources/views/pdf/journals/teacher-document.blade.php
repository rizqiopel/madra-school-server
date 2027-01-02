<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Administrasi Harian Guru — {{ $assignment->subject?->nama }} ({{ $assignment->schoolClass?->nama }})</title>
    <style>
        @page { margin: 16mm 14mm; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 9.5pt; color: #111827; line-height: 1.35; }
        .page-break { page-break-after: always; }
        .cover-box { border: 2px solid #1f2937; padding: 26mm 18mm; text-align: center; min-height: 215mm; }
        .cover-logo { max-height: 84px; margin-bottom: 14px; }
        .cover-title { font-size: 18pt; font-weight: bold; letter-spacing: 0.5px; margin: 16px 0 6px; text-transform: uppercase; }
        .cover-sub { font-size: 12pt; color: #374151; margin-bottom: 24px; }
        .cover-meta { width: 85%; margin: 20px auto; border-collapse: collapse; text-align: left; font-size: 10.5pt; }
        .cover-meta td { padding: 7px 6px; border-bottom: 1px solid #e5e7eb; }
        .cover-meta td.label { width: 38%; font-weight: bold; color: #374151; }
        .cover-footer { margin-top: 32mm; font-size: 11pt; font-weight: bold; text-transform: uppercase; }
        .doc-header { border-bottom: 2px solid #111827; padding-bottom: 6px; margin-bottom: 10px; }
        .doc-header h2 { margin: 0 0 2px; font-size: 12pt; text-transform: uppercase; }
        .doc-header p { margin: 0; font-size: 8.5pt; color: #4b5563; }
        .meta-bar { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 8.8pt; }
        .meta-bar td { padding: 2px 4px; }
        table.grid { width: 100%; border-collapse: collapse; font-size: 8.5pt; }
        table.grid th, table.grid td { border: 1px solid #374151; padding: 4px 5px; }
        table.grid th { background-color: #f3f4f6; text-align: center; font-weight: bold; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .sign-grid { width: 100%; margin-top: 18px; border-collapse: collapse; font-size: 9pt; }
        .sign-grid td { width: 50%; vertical-align: top; }
        .sign-space { height: 48px; }
    </style>
</head>
<body>
@php
    $showCover = in_array($section, ['cover', 'bundle'], true);
    $showGrades = in_array($section, ['grades', 'bundle'], true);
    $showAttendance = in_array($section, ['attendance', 'bundle'], true);
    $showJournal = in_array($section, ['journal', 'bundle'], true);
    $schoolName = $school?->nama_sekolah ?? 'Madrasah';
    $periodLabel = $assignment->academicPeriod
        ? $assignment->academicPeriod->tahun_ajaran . ' — Semester ' . ucfirst((string) $assignment->academicPeriod->semester)
        : '—';
@endphp

@if($showCover)
    <div class="cover-box {{ $section === 'bundle' ? 'page-break' : '' }}">
        @if($logoDataUri)
            <img src="{{ $logoDataUri }}" alt="Logo Madrasah" class="cover-logo">
        @endif
        <div class="cover-title">Dokumen Administrasi Harian Guru</div>
        <div class="cover-sub">Jurnal Mengajar • Daftar Nilai • Daftar Hadir Siswa</div>

        <table class="cover-meta">
            <tr>
                <td class="label">Nama Guru</td>
                <td>: {{ $assignment->teacher?->nama ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">NIP / NUPTK</td>
                <td>: {{ $assignment->teacher?->nip ?: '—' }}</td>
            </tr>
            <tr>
                <td class="label">Mata Pelajaran</td>
                <td>: {{ $assignment->subject?->nama ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Kelas / Rombel</td>
                <td>: Kelas {{ $assignment->schoolClass?->tingkat ?? '—' }} / {{ $assignment->schoolClass?->nama ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Tahun Ajaran / Semester</td>
                <td>: {{ $periodLabel }}</td>
            </tr>
            <tr>
                <td class="label">Jumlah Jam (JTM)</td>
                <td>: {{ $assignment->hours_per_week }} JP / pekan</td>
            </tr>
        </table>

        <div class="cover-footer">
            {{ $schoolName }}<br>
            <span style="font-size: 9pt; font-weight: normal; text-transform: none;">
                @if($school?->nsm) NSM: {{ $school->nsm }} @endif
                @if($school?->npsn) • NPSN: {{ $school->npsn }} @endif
            </span>
        </div>
    </div>
@endif

@if($showGrades)
    <div class="{{ $section === 'bundle' ? 'page-break' : '' }}">
        <div class="doc-header">
            <h2>Daftar Nilai Siswa</h2>
            <p>{{ $schoolName }} — {{ $periodLabel }}</p>
        </div>
        <table class="meta-bar">
            <tr>
                <td><strong>Guru:</strong> {{ $assignment->teacher?->nama ?? '—' }}</td>
                <td><strong>Mapel:</strong> {{ $assignment->subject?->nama ?? '—' }}</td>
                <td><strong>Rombel:</strong> {{ $assignment->schoolClass?->nama ?? '—' }}</td>
            </tr>
        </table>
        <table class="grid">
            <thead>
                <tr>
                    <th style="width: 28px;">No</th>
                    <th style="width: 82px;">NISN</th>
                    <th>Nama Siswa</th>
                    <th style="width: 26px;">L/P</th>
                    <th style="width: 55px;">Formatif</th>
                    <th style="width: 48px;">STS</th>
                    <th style="width: 48px;">SAS</th>
                    <th style="width: 55px;">Nilai Akhir</th>
                    <th style="width: 46px;">Predikat</th>
                    <th style="width: 90px;">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($students as $index => $student)
                    @php $grade = $gradesByStudent->get($student->id); @endphp
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td class="text-center">{{ $student->nisn }}</td>
                        <td>{{ $student->nama }}</td>
                        <td class="text-center">{{ $student->jenis_kelamin }}</td>
                        <td class="text-center">{{ $grade?->formatif_score ?? '' }}</td>
                        <td class="text-center">{{ $grade?->sts_score ?? '' }}</td>
                        <td class="text-center">{{ $grade?->sas_score ?? '' }}</td>
                        <td class="text-center">{{ $grade?->final_score ?? '' }}</td>
                        <td class="text-center">{{ $grade?->predicate ?? '' }}</td>
                        <td>{{ $grade?->description ?? '' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center">Belum ada siswa terdaftar di rombel ini.</td>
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
                <td style="padding-left: 40px;">
                    {{ $printedDate }}<br>Guru Mata Pelajaran
                    <div class="sign-space"></div>
                    <strong>{{ $assignment->teacher?->nama ?? '____________________' }}</strong><br>
                    @if($assignment->teacher?->nip) NIP. {{ $assignment->teacher->nip }} @endif
                </td>
            </tr>
        </table>
    </div>
@endif

@if($showAttendance)
    <div class="{{ $section === 'bundle' ? 'page-break' : '' }}">
        <div class="doc-header">
            <h2>Daftar Hadir Siswa Mata Pelajaran</h2>
            <p>{{ $schoolName }} — {{ $periodLabel }}</p>
        </div>
        <table class="meta-bar">
            <tr>
                <td><strong>Guru:</strong> {{ $assignment->teacher?->nama ?? '—' }}</td>
                <td><strong>Mapel:</strong> {{ $assignment->subject?->nama ?? '—' }}</td>
                <td><strong>Rombel:</strong> {{ $assignment->schoolClass?->nama ?? '—' }}</td>
            </tr>
        </table>
        <table class="grid">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 24px;">No</th>
                    <th rowspan="2">Nama Siswa</th>
                    <th rowspan="2" style="width: 22px;">L/P</th>
                    <th colspan="12">Pertemuan / Tanggal</th>
                    <th colspan="4">Rekap</th>
                </tr>
                <tr>
                    @for($p = 1; $p <= 12; $p++)
                        <th style="width: 22px;">{{ $p }}</th>
                    @endfor
                    <th style="width: 22px;">H</th>
                    <th style="width: 22px;">S</th>
                    <th style="width: 22px;">I</th>
                    <th style="width: 22px;">A</th>
                </tr>
            </thead>
            <tbody>
                @forelse($students as $index => $student)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td>{{ $student->nama }}</td>
                        <td class="text-center">{{ $student->jenis_kelamin }}</td>
                        @for($p = 1; $p <= 12; $p++)
                            <td>&nbsp;</td>
                        @endfor
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="19" class="text-center">Belum ada siswa terdaftar di rombel ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endif

@if($showJournal)
    <div>
        <div class="doc-header">
            <h2>Jurnal Harian Mengajar Guru</h2>
            <p>{{ $schoolName }} — {{ $periodLabel }}</p>
        </div>
        <table class="meta-bar">
            <tr>
                <td><strong>Guru:</strong> {{ $assignment->teacher?->nama ?? '—' }}</td>
                <td><strong>Mapel:</strong> {{ $assignment->subject?->nama ?? '—' }}</td>
                <td><strong>Rombel:</strong> {{ $assignment->schoolClass?->nama ?? '—' }}</td>
            </tr>
        </table>
        <table class="grid">
            <thead>
                <tr>
                    <th style="width: 24px;">No</th>
                    <th style="width: 68px;">Tanggal</th>
                    <th style="width: 44px;">Jam Ke</th>
                    <th style="width: 34px;">Pert.</th>
                    <th>Materi / Tujuan Pembelajaran</th>
                    <th>Kegiatan & Catatan Pembelajaran</th>
                    <th style="width: 85px;">Kehadiran</th>
                    <th style="width: 48px;">Paraf</th>
                </tr>
            </thead>
            <tbody>
                @foreach($journals as $idx => $entry)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="text-center">{{ $entry->journal_date?->format('d/m/Y') }}</td>
                        <td class="text-center">{{ $entry->jam_ke ?? '—' }}</td>
                        <td class="text-center">{{ $entry->meeting_number ?? '—' }}</td>
                        <td>{{ $entry->topic }}</td>
                        <td>{{ trim(($entry->activities ?? '') . ($entry->notes ? ' — ' . $entry->notes : '')) }}</td>
                        <td class="text-center">{{ $entry->attendance_summary ?? '—' }}</td>
                        <td>&nbsp;</td>
                    </tr>
                @endforeach
                @php $blankRows = max(12 - $journals->count(), 5); @endphp
                @for($b = 1; $b <= $blankRows; $b++)
                    <tr>
                        <td class="text-center">{{ $journals->count() + $b }}</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td style="height: 20px;">&nbsp;</td>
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
                <td style="padding-left: 40px;">
                    {{ $printedDate }}<br>Guru Mata Pelajaran
                    <div class="sign-space"></div>
                    <strong>{{ $assignment->teacher?->nama ?? '____________________' }}</strong>
                </td>
            </tr>
        </table>
    </div>
@endif
</body>
</html>
