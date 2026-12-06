<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_profiles', function (Blueprint $table): void {
            $table->foreignId('headmaster_teacher_id')
                ->nullable()
                ->after('nama_kepala_madrasah')
                ->constrained('teachers')
                ->nullOnDelete();
        });

        Schema::table('students', function (Blueprint $table): void {
            $table->date('tanggal_keluar')->nullable()->after('status');
            $table->string('keterangan_keluar', 255)->nullable()->after('tanggal_keluar');
        });

        Schema::table('teachers', function (Blueprint $table): void {
            $table->date('tanggal_keluar')->nullable()->after('status');
            $table->string('keterangan_keluar', 255)->nullable()->after('tanggal_keluar');
        });

        DB::table('students')->where('status', 'pindah')->update(['status' => 'mutasi']);
    }

    public function down(): void
    {
        DB::table('students')->where('status', 'mutasi')->update(['status' => 'pindah']);

        Schema::table('teachers', function (Blueprint $table): void {
            $table->dropColumn(['tanggal_keluar', 'keterangan_keluar']);
        });

        Schema::table('students', function (Blueprint $table): void {
            $table->dropColumn(['tanggal_keluar', 'keterangan_keluar']);
        });

        Schema::table('school_profiles', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('headmaster_teacher_id');
        });
    }
};
