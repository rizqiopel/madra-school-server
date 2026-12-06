<?php

namespace App\Support;

class MadrasahCurriculum
{
    /**
     * Kelompok mata pelajaran baku sesuai KMA 450/2024 & KMA 1503/2025.
     *
     * @return list<string>
     */
    public static function subjectGroups(?string $jenjang = null): array
    {
        $groups = [
            'PAI & Bahasa Arab',
            'Umum',
            'Pilihan',
            'Muatan Lokal',
            'Kokurikuler (P5RA)',
        ];

        if ($jenjang === 'MAK' || $jenjang === null) {
            $groups[] = 'Kejuruan';
        }

        return $groups;
    }

    /**
     * Daftar mata pelajaran standar Kemenag (KMA 450/2024 & KMA 1503/2025) per jenjang.
     *
     * @return list<array{kode: string, nama: string, kelompok: string, kkm: int}>
     */
    public static function defaultSubjectsForJenjang(string $jenjang): array
    {
        return match ($jenjang) {
            'RA' => [
                ['kode' => 'NABP', 'nama' => 'Nilai Agama dan Budi Pekerti', 'kelompok' => 'PAI & Bahasa Arab', 'kkm' => 75],
                ['kode' => 'JADI', 'nama' => 'Jati Diri', 'kelompok' => 'Umum', 'kkm' => 75],
                ['kode' => 'LIT', 'nama' => 'Dasar Literasi, Matematika, Sains, Teknologi, Rekayasa, dan Seni', 'kelompok' => 'Umum', 'kkm' => 75],
                ['kode' => 'P5RA', 'nama' => 'Projek Penguatan Profil Pelajar Pancasila & Rahmatan Lil Alamin', 'kelompok' => 'Kokurikuler (P5RA)', 'kkm' => 75],
            ],
            'MI' => [
                ['kode' => 'QH', 'nama' => "Al-Qur'an Hadis", 'kelompok' => 'PAI & Bahasa Arab', 'kkm' => 75],
                ['kode' => 'AA', 'nama' => 'Akidah Akhlak', 'kelompok' => 'PAI & Bahasa Arab', 'kkm' => 75],
                ['kode' => 'FIQ', 'nama' => 'Fikih', 'kelompok' => 'PAI & Bahasa Arab', 'kkm' => 75],
                ['kode' => 'SKI', 'nama' => 'Sejarah Kebudayaan Islam', 'kelompok' => 'PAI & Bahasa Arab', 'kkm' => 75],
                ['kode' => 'BAR', 'nama' => 'Bahasa Arab', 'kelompok' => 'PAI & Bahasa Arab', 'kkm' => 75],
                ['kode' => 'PPKN', 'nama' => 'Pendidikan Pancasila', 'kelompok' => 'Umum', 'kkm' => 75],
                ['kode' => 'BIN', 'nama' => 'Bahasa Indonesia', 'kelompok' => 'Umum', 'kkm' => 75],
                ['kode' => 'MTK', 'nama' => 'Matematika', 'kelompok' => 'Umum', 'kkm' => 75],
                ['kode' => 'IPAS', 'nama' => 'Ilmu Pengetahuan Alam dan Sosial (IPAS)', 'kelompok' => 'Umum', 'kkm' => 75],
                ['kode' => 'SBDP', 'nama' => 'Seni Budaya dan Prakarya', 'kelompok' => 'Umum', 'kkm' => 75],
                ['kode' => 'PJOK', 'nama' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan', 'kelompok' => 'Umum', 'kkm' => 75],
                ['kode' => 'BIG', 'nama' => 'Bahasa Inggris', 'kelompok' => 'Pilihan', 'kkm' => 75],
                ['kode' => 'P5RA', 'nama' => 'Projek P5RA', 'kelompok' => 'Kokurikuler (P5RA)', 'kkm' => 75],
            ],
            'MTs' => [
                ['kode' => 'QH', 'nama' => "Al-Qur'an Hadis", 'kelompok' => 'PAI & Bahasa Arab', 'kkm' => 75],
                ['kode' => 'AA', 'nama' => 'Akidah Akhlak', 'kelompok' => 'PAI & Bahasa Arab', 'kkm' => 75],
                ['kode' => 'FIQ', 'nama' => 'Fikih', 'kelompok' => 'PAI & Bahasa Arab', 'kkm' => 75],
                ['kode' => 'SKI', 'nama' => 'Sejarah Kebudayaan Islam', 'kelompok' => 'PAI & Bahasa Arab', 'kkm' => 75],
                ['kode' => 'BAR', 'nama' => 'Bahasa Arab', 'kelompok' => 'PAI & Bahasa Arab', 'kkm' => 75],
                ['kode' => 'PPKN', 'nama' => 'Pendidikan Pancasila', 'kelompok' => 'Umum', 'kkm' => 75],
                ['kode' => 'BIN', 'nama' => 'Bahasa Indonesia', 'kelompok' => 'Umum', 'kkm' => 75],
                ['kode' => 'MTK', 'nama' => 'Matematika', 'kelompok' => 'Umum', 'kkm' => 75],
                ['kode' => 'IPA', 'nama' => 'Ilmu Pengetahuan Alam', 'kelompok' => 'Umum', 'kkm' => 75],
                ['kode' => 'IPS', 'nama' => 'Ilmu Pengetahuan Sosial', 'kelompok' => 'Umum', 'kkm' => 75],
                ['kode' => 'BIG', 'nama' => 'Bahasa Inggris', 'kelompok' => 'Umum', 'kkm' => 75],
                ['kode' => 'SBK', 'nama' => 'Seni Budaya dan Prakarya', 'kelompok' => 'Umum', 'kkm' => 75],
                ['kode' => 'PJOK', 'nama' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan', 'kelompok' => 'Umum', 'kkm' => 75],
                ['kode' => 'INF', 'nama' => 'Informatika', 'kelompok' => 'Umum', 'kkm' => 75],
                ['kode' => 'P5RA', 'nama' => 'Projek P5RA', 'kelompok' => 'Kokurikuler (P5RA)', 'kkm' => 75],
            ],
            'MA', 'MAK' => array_values(array_merge([
                ['kode' => 'QH', 'nama' => "Al-Qur'an Hadis", 'kelompok' => 'PAI & Bahasa Arab', 'kkm' => 75],
                ['kode' => 'AA', 'nama' => 'Akidah Akhlak', 'kelompok' => 'PAI & Bahasa Arab', 'kkm' => 75],
                ['kode' => 'FIQ', 'nama' => 'Fikih', 'kelompok' => 'PAI & Bahasa Arab', 'kkm' => 75],
                ['kode' => 'SKI', 'nama' => 'Sejarah Kebudayaan Islam', 'kelompok' => 'PAI & Bahasa Arab', 'kkm' => 75],
                ['kode' => 'BAR', 'nama' => 'Bahasa Arab', 'kelompok' => 'PAI & Bahasa Arab', 'kkm' => 75],
                ['kode' => 'PPKN', 'nama' => 'Pendidikan Pancasila', 'kelompok' => 'Umum', 'kkm' => 75],
                ['kode' => 'BIN', 'nama' => 'Bahasa Indonesia', 'kelompok' => 'Umum', 'kkm' => 75],
                ['kode' => 'MTK', 'nama' => 'Matematika', 'kelompok' => 'Umum', 'kkm' => 75],
                ['kode' => 'BIG', 'nama' => 'Bahasa Inggris', 'kelompok' => 'Umum', 'kkm' => 75],
                ['kode' => 'SEJ', 'nama' => 'Sejarah', 'kelompok' => 'Umum', 'kkm' => 75],
                ['kode' => 'SBK', 'nama' => 'Seni Budaya dan Prakarya', 'kelompok' => 'Umum', 'kkm' => 75],
                ['kode' => 'PJOK', 'nama' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan', 'kelompok' => 'Umum', 'kkm' => 75],
                ['kode' => 'INF', 'nama' => 'Informatika', 'kelompok' => 'Umum', 'kkm' => 75],
                ['kode' => 'FIS', 'nama' => 'Fisika', 'kelompok' => 'Pilihan', 'kkm' => 75],
                ['kode' => 'KIM', 'nama' => 'Kimia', 'kelompok' => 'Pilihan', 'kkm' => 75],
                ['kode' => 'BIO', 'nama' => 'Biologi', 'kelompok' => 'Pilihan', 'kkm' => 75],
                ['kode' => 'EKO', 'nama' => 'Ekonomi', 'kelompok' => 'Pilihan', 'kkm' => 75],
                ['kode' => 'SOS', 'nama' => 'Sosiologi', 'kelompok' => 'Pilihan', 'kkm' => 75],
                ['kode' => 'GEO', 'nama' => 'Geografi', 'kelompok' => 'Pilihan', 'kkm' => 75],
                ['kode' => 'P5RA', 'nama' => 'Projek P5RA', 'kelompok' => 'Kokurikuler (P5RA)', 'kkm' => 75],
            ], $jenjang === 'MAK' ? [
                ['kode' => 'KEJ', 'nama' => 'Dasar-Dasar Program Keahlian (Kejuruan)', 'kelompok' => 'Kejuruan', 'kkm' => 75],
            ] : [])),
            default => [],
        };
    }
}
