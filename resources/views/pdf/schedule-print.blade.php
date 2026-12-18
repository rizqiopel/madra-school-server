<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Jadwal Pelajaran — {{ $subtitle }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 10pt; color: #111; margin: 0; padding: 14px; }
        .no-print { text-align: right; margin-bottom: 10px; }
        .no-print button { padding: 7px 14px; background: #065f46; color: #fff; border: none; border-radius: 6px; cursor: pointer; }
        @media print { body { padding: 0; } .no-print { display: none; } }
        h2 { text-align: center; margin: 6px 0 2px; font-size: 13pt; }
        .sub { text-align: center; font-size: 10pt; color: #444; margin-bottom: 14px; }
        .grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
        .day-card { border: 1px solid #333; border-radius: 4px; page-break-inside: avoid; }
        .day-header { background: #ecfdf5; border-bottom: 1px solid #333; padding: 5px 8px; font-weight: bold; display: flex; justify-content: space-between; align-items: center; }
        .day-badge { font-size: 7.5pt; font-weight: normal; color: #065f46; border: 1px solid #a7f3d0; padding: 1px 5px; border-radius: 3px; background: #fff; }
        .item { padding: 5px 8px; border-bottom: 1px dashed #ccc; font-size: 9pt; }
        .item:last-child { border-bottom: none; }
        .time { font-family: monospace; font-weight: bold; color: #065f46; }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" onclick="window.print()">Cetak Jadwal Pelajaran</button>
    </div>

    @include('pdf.partials.letterhead', ['letterhead' => $letterhead])

    <h2>JADWAL PELAJARAN — {{ strtoupper($subtitle) }}</h2>
    <div class="sub">Tahun Pelajaran {{ $periodLabel }}</div>

    <div class="grid">
        @foreach($days as $dayNum => $dayName)
            <div class="day-card">
                <div class="day-header">
                    <span>{{ $dayName }}</span>
                    @if($dayNum === 5)
                        <span class="day-badge">Jadwal Jumat</span>
                    @endif
                </div>
                @forelse($schedulesByDay->get($dayNum, collect()) as $item)
                    <div class="item">
                        <div><span class="time">{{ $item->start_time }}–{{ $item->end_time }}</span> (Jam ke-{{ $item->period_number }})</div>
                        <div><strong>{{ $item->subject->nama }}</strong> — {{ $item->schoolClass->nama }}</div>
                        <div style="color:#444;">{{ $item->teacher->nama }}{{ $item->room ? ' • '.$item->room : '' }}</div>
                    </div>
                @empty
                    <div class="item" style="color:#777; font-style:italic;">Tidak ada jadwal</div>
                @endforelse
            </div>
        @endforeach
    </div>
</body>
</html>
