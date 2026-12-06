<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_profiles', function (Blueprint $table) {
            $table->string('nsm', 30)->nullable()->unique()->after('nama_sekolah');
            $table->string('status_madrasah', 30)->default('Swasta')->after('akreditasi');
            $table->string('nama_kepala_madrasah', 150)->nullable()->after('status_madrasah');
            $table->string('desa', 100)->nullable()->after('alamat');
            $table->string('kecamatan', 100)->nullable()->after('desa');
            $table->string('kabupaten', 100)->nullable()->after('kecamatan');
            $table->string('provinsi', 100)->nullable()->after('kabupaten');
            $table->string('kode_pos', 10)->nullable()->after('provinsi');
            $table->string('email', 150)->nullable()->after('telepon');
        });
    }

    public function down(): void
    {
        Schema::table('school_profiles', function (Blueprint $table) {
            $table->dropUnique(['nsm']);
            $table->dropColumn([
                'nsm',
                'status_madrasah',
                'nama_kepala_madrasah',
                'desa',
                'kecamatan',
                'kabupaten',
                'provinsi',
                'kode_pos',
                'email',
            ]);
        });
    }
};
