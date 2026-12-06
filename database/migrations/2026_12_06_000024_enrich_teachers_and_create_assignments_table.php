<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            $table->string('jenis_kelamin', 1)->nullable()->after('nama');
            $table->date('tanggal_lahir')->nullable()->after('jenis_kelamin');
            $table->date('tanggal_mulai_tugas')->nullable()->after('tanggal_lahir');
            $table->string('email', 150)->nullable()->after('telepon');
            $table->string('jenis_kepegawaian', 50)->nullable()->after('email');
            $table->string('jabatan', 120)->nullable()->after('jenis_kepegawaian');
            $table->string('pendidikan', 100)->nullable()->after('jabatan');
            $table->text('alamat')->nullable()->after('pendidikan');
            $table->softDeletes();
        });

        Schema::create('employee_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
            $table->foreignId('academic_period_id')->nullable()->constrained('academic_periods')->nullOnDelete();
            $table->string('position', 120);
            $table->string('assignment_type', 50)->default('Fungsional');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_assignments');

        Schema::table('teachers', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn([
                'jenis_kelamin',
                'tanggal_lahir',
                'tanggal_mulai_tugas',
                'email',
                'jenis_kepegawaian',
                'jabatan',
                'pendidikan',
                'alamat',
            ]);
        });
    }
};
