<?php

namespace Database\Seeders;

use App\Models\FinanceFund;
use App\Models\InventoryLocation;
use App\Models\StudentFeeType;
use Illuminate\Database\Seeder;

class FinanceDefaultsSeeder extends Seeder
{
    public function run(): void
    {
        $bos = FinanceFund::query()->firstOrCreate(
            ['code' => 'BOS'],
            [
                'name' => 'Dana BOS Kemenag',
                'type' => 'bos',
                'opening_balance' => 0,
                'description' => 'Bantuan Operasional Sekolah / Madrasah dari Kementerian Agama.',
                'is_active' => true,
            ],
        );

        $komite = FinanceFund::query()->firstOrCreate(
            ['code' => 'KOMITE'],
            [
                'name' => 'Kas Komite & SPP',
                'type' => 'komite',
                'opening_balance' => 0,
                'description' => 'Iuran komite madrasah dan pembayaran SPP siswa.',
                'is_active' => true,
            ],
        );

        FinanceFund::query()->firstOrCreate(
            ['code' => 'KAS-OPS'],
            [
                'name' => 'Kas Operasional / Infaq',
                'type' => 'operasional',
                'opening_balance' => 0,
                'description' => 'Kas umum operasional, infaq, dan sumbangan tidak mengikat.',
                'is_active' => true,
            ],
        );

        $feeTypes = [
            ['code' => 'SPP', 'name' => 'SPP Bulanan', 'default_amount' => 150000, 'frequency' => 'monthly', 'default_fund_id' => $komite->id],
            ['code' => 'KEGIATAN', 'name' => 'Iuran Kegiatan Tahunan', 'default_amount' => 250000, 'frequency' => 'annual', 'default_fund_id' => $komite->id],
            ['code' => 'SERAGAM', 'name' => 'Seragam & Atribut', 'default_amount' => 350000, 'frequency' => 'once', 'default_fund_id' => $bos->id],
        ];

        foreach ($feeTypes as $ft) {
            StudentFeeType::query()->firstOrCreate(['code' => $ft['code']], $ft);
        }

        $locations = [
            ['code' => 'R-TU', 'name' => 'Ruang Tata Usaha', 'building' => 'Gedung Utama'],
            ['code' => 'R-GURU', 'name' => 'Ruang Guru', 'building' => 'Gedung Utama'],
            ['code' => 'LAB-KOM', 'name' => 'Laboratorium Komputer', 'building' => 'Gedung Utama'],
            ['code' => 'PERPUS', 'name' => 'Perpustakaan Madrasah', 'building' => 'Gedung Utama'],
        ];

        foreach ($locations as $loc) {
            InventoryLocation::query()->firstOrCreate(['code' => $loc['code']], $loc);
        }
    }
}
