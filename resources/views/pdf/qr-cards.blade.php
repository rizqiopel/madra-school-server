<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        body { font-family: Arial, Helvetica, sans-serif; margin: 0; padding: 14px; background: #fff; color: #111; }
        .no-print { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #ddd; }
        .no-print button { padding: 8px 16px; background: #065f46; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; }
        @media print { body { padding: 0; } .no-print { display: none; } }
        .cards { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
        .card { border: 1.5px solid #065f46; border-radius: 8px; padding: 10px; text-align: center; page-break-inside: avoid; }
        .school { font-size: 8.5pt; font-weight: bold; color: #065f46; text-transform: uppercase; border-bottom: 1px solid #d1fae5; padding-bottom: 4px; margin-bottom: 6px; }
        .badge { display: inline-block; font-size: 7pt; font-weight: bold; background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; padding: 1px 6px; border-radius: 99px; margin-bottom: 5px; }
        .qr img { width: 120px; height: 120px; display: block; margin: 4px auto; }
        .name { font-size: 9.5pt; font-weight: bold; margin-top: 4px; }
        .id { font-family: monospace; font-size: 8pt; color: #333; margin-top: 2px; }
        .sub { font-size: 7.5pt; color: #555; margin-top: 2px; }
    </style>
</head>
<body>
    <div class="no-print">
        <strong>{{ $title }} ({{ count($cards) }} kartu)</strong>
        <button type="button" onclick="window.print()">Cetak Kartu QR</button>
    </div>

    <div class="cards">
        @foreach($cards as $card)
            <div class="card">
                <div class="school">{{ $schoolName }}</div>
                <div class="badge">KARTU PRESENSI {{ $card['role'] }}</div>
                <div class="qr"><img src="{{ $card['qr_svg'] }}" alt="QR {{ $card['name'] }}"></div>
                <div class="name">{{ $card['name'] }}</div>
                <div class="id">{{ $card['identifier'] }}</div>
                <div class="sub">{{ $card['sub'] }}</div>
            </div>
        @endforeach
    </div>
</body>
</html>
