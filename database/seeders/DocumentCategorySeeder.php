<?php

namespace Database\Seeders;

use App\Models\DocumentCategory;
use Illuminate\Database\Seeder;

class DocumentCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Kelembagaan', 'description' => 'SK pendirian, izin operasional, profil, dan legalitas madrasah'],
            ['name' => 'Akademik', 'description' => 'Kurikulum, kalender pendidikan, jadwal, dan dokumen ujian'],
            ['name' => 'Kesiswaan', 'description' => 'Buku induk, mutasi, prestasi, dan dokumen peserta didik'],
            ['name' => 'Kepegawaian', 'description' => 'SK guru/pegawai, ijazah, sertifikat, dan berkas GTK'],
            ['name' => 'Keuangan', 'description' => 'RKAM, laporan BOS, kwitansi, dan bukti transaksi'],
            ['name' => 'Sarana & Prasarana', 'description' => 'Inventaris, sertifikat tanah, dan pemeliharaan aset'],
            ['name' => 'Surat Menyurat', 'description' => 'Arsip surat masuk, surat keluar, dan disposisi'],
            ['name' => 'Akreditasi', 'description' => 'Borang, instrumen, dan bukti fisik akreditasi'],
            ['name' => 'Kegiatan Madrasah', 'description' => 'Proposal, laporan kegiatan, notulen rapat, dan dokumentasi'],
        ];

        foreach ($categories as $item) {
            DocumentCategory::query()->firstOrCreate(
                ['name' => $item['name']],
                ['description' => $item['description']],
            );
        }
    }
}
