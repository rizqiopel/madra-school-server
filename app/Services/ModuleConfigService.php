<?php

namespace App\Services;

use App\Models\SystemSetting;

class ModuleConfigService
{
    public const SETTING_KEY = 'enabled_modules';

    /**
     * Daftar modul opsional yang dapat diaktifkan/dinonaktifkan oleh Super Admin.
     * Modul inti (Dashboard, Data Master, Pengguna & Peran, Server LAN, Backup, Audit Log) selalu aktif.
     *
     * @var array<string, array{label: string, description: string, category: string, default: bool}>
     */
    public const MODULES = [
        'administration' => [
            'label' => 'Persuratan & Administrasi TU',
            'description' => 'Surat Masuk, Disposisi, Surat Keluar PDF, Layanan Surat, Kop & Template, serta Agenda Madrasah.',
            'category' => 'Administrasi & Arsip',
            'default' => true,
        ],
        'archive' => [
            'label' => 'Arsip Digital',
            'description' => 'Penyimpanan dokumen privat madrasah terstruktur per kategori arsip.',
            'category' => 'Administrasi & Arsip',
            'default' => true,
        ],
        'hr' => [
            'label' => 'Cuti & Izin GTK',
            'description' => 'Pengajuan, persetujuan, dan sinkronisasi cuti/izin/dinas luar guru & tenaga kependidikan.',
            'category' => 'Administrasi & Arsip',
            'default' => true,
        ],
        'schedule' => [
            'label' => 'Tugas Mengajar & Jadwal Pelajaran',
            'description' => 'Pembagian JTM, ketersediaan guru, master slot jam, generator jadwal otomatis, dan cetak jadwal.',
            'category' => 'Akademik & Pembelajaran',
            'default' => true,
        ],
        'attendance' => [
            'label' => 'Presensi QR & Kehadiran',
            'description' => 'Scanner QR kamera/USB, presensi harian siswa & GTK, kartu QR, aturan jam masuk, dan rekap kehadiran.',
            'category' => 'Akademik & Pembelajaran',
            'default' => true,
        ],
        'journals' => [
            'label' => 'Jurnal Harian Guru & Administrasi Kelas',
            'description' => 'Jurnal mengajar guru, jurnal kelas harian, serta paket cetak PDF Cover, Daftar Nilai, Daftar Hadir, dan Absensi.',
            'category' => 'Akademik & Pembelajaran',
            'default' => true,
        ],
        'grading' => [
            'label' => 'Penilaian, Rapor & Kenaikan Kelas',
            'description' => 'Input nilai Formatif/STS/SAS, catatan wali kelas, cetak Rapor PDF offline, dan kenaikan kelas massal.',
            'category' => 'Akademik & Pembelajaran',
            'default' => true,
        ],
        'cbt' => [
            'label' => 'Bank Soal & Ujian CBT',
            'description' => 'Bank soal PG/Benar-Salah/Esai, impor Excel soal, dan ujian CBT LAN anti-contek.',
            'category' => 'CBT & LMS',
            'default' => true,
        ],
        'lms' => [
            'label' => 'LMS (Materi & Tugas Siswa)',
            'description' => 'Berbagi materi pembelajaran, pengumpulan tugas siswa, dan penilaian tugas via LAN.',
            'category' => 'CBT & LMS',
            'default' => true,
        ],
        'finance' => [
            'label' => 'Keuangan BOS & SPP',
            'description' => 'Buku Kas Umum multi sumber dana, tagihan SPP siswa, pembayaran cicilan/lunas, dan kuitansi PDF A5.',
            'category' => 'Keuangan & Sarpras',
            'default' => true,
        ],
        'inventory' => [
            'label' => 'Inventaris Sarpras',
            'description' => 'Pendataan ruangan, barang inventaris, peminjaman/pengembalian, dan log pemeliharaan.',
            'category' => 'Keuangan & Sarpras',
            'default' => true,
        ],
        'ai' => [
            'label' => 'Asisten AI (Opsional)',
            'description' => 'Menu Asisten AI dan pengaturan provider LLM lokal (Ollama/LM Studio) maupun Cloud BYOK.',
            'category' => 'Ekstensi Opsional',
            'default' => true,
        ],
    ];

    /**
     * @return array<string, bool>
     */
    public function enabledMap(): array
    {
        $raw = SystemSetting::getValue(self::SETTING_KEY);
        $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        $saved = is_array($decoded) ? $decoded : [];

        $map = [];
        foreach (self::MODULES as $key => $meta) {
            $map[$key] = array_key_exists($key, $saved)
                ? (bool) $saved[$key]
                : $meta['default'];
        }

        return $map;
    }

    public function isEnabled(string $module): bool
    {
        if (! array_key_exists($module, self::MODULES)) {
            return true;
        }

        return $this->enabledMap()[$module] ?? true;
    }

    public function labelFor(string $module): string
    {
        return self::MODULES[$module]['label'] ?? $module;
    }

    /**
     * @param  array<string, bool|int|string>  $states
     * @return array<string, bool>
     */
    public function update(array $states): array
    {
        $current = $this->enabledMap();

        foreach (self::MODULES as $key => $meta) {
            if (array_key_exists($key, $states)) {
                $current[$key] = filter_var($states[$key], FILTER_VALIDATE_BOOLEAN);
            }
        }

        SystemSetting::setValue(self::SETTING_KEY, json_encode($current, JSON_UNESCAPED_UNICODE) ?: '{}');

        return $current;
    }

    /**
     * @return list<array{key: string, label: string, description: string, category: string, enabled: bool}>
     */
    public function catalog(): array
    {
        $map = $this->enabledMap();
        $items = [];

        foreach (self::MODULES as $key => $meta) {
            $items[] = [
                'key' => $key,
                'label' => $meta['label'],
                'description' => $meta['description'],
                'category' => $meta['category'],
                'enabled' => $map[$key] ?? $meta['default'],
            ];
        }

        return $items;
    }
}
