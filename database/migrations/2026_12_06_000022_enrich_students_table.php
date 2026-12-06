<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('nism', 18)->nullable()->unique()->after('nis');
            $table->string('nik', 30)->nullable()->after('nism');
            $table->string('tempat_lahir', 100)->nullable()->after('jenis_kelamin');
            $table->date('tanggal_lahir')->nullable()->after('tempat_lahir');
            $table->string('agama', 30)->nullable()->default('Islam')->after('tanggal_lahir');
            $table->text('alamat')->nullable()->after('agama');
            $table->string('telepon', 32)->nullable()->after('alamat');
            $table->date('tanggal_masuk')->nullable()->after('telepon');
            $table->string('status_masuk', 30)->default('Baru')->after('tanggal_masuk');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropUnique(['nism']);
            $table->dropColumn([
                'nism',
                'nik',
                'tempat_lahir',
                'tanggal_lahir',
                'agama',
                'alamat',
                'telepon',
                'tanggal_masuk',
                'status_masuk',
            ]);
        });
    }
};
