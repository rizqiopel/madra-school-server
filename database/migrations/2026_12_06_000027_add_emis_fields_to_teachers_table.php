<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teachers', function (Blueprint $table): void {
            $table->string('nik', 16)->nullable()->unique()->after('nuptk');
            $table->string('tempat_lahir', 100)->nullable()->after('jenis_kelamin');
            $table->string('kategori_gtk', 32)->default('guru')->after('jenis_kepegawaian');
        });
    }

    public function down(): void
    {
        Schema::table('teachers', function (Blueprint $table): void {
            $table->dropUnique(['nik']);
            $table->dropColumn(['nik', 'tempat_lahir', 'kategori_gtk']);
        });
    }
};
