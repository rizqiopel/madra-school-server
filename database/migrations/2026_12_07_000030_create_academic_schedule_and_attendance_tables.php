<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teaching_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_period_id')
                ->constrained('academic_periods')
                ->cascadeOnDelete();
            $table->foreignId('class_id')
                ->constrained('classes')
                ->cascadeOnDelete();
            $table->foreignId('subject_id')
                ->constrained('subjects')
                ->cascadeOnDelete();
            $table->foreignId('teacher_id')
                ->constrained('teachers')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('hours_per_week')->default(2);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['academic_period_id', 'class_id', 'subject_id'], 'ta_period_class_subject_unique');
            $table->index(['academic_period_id', 'teacher_id'], 'ta_period_teacher_idx');
        });

        Schema::create('lesson_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_period_id')
                ->constrained('academic_periods')
                ->cascadeOnDelete();
            $table->foreignId('teaching_assignment_id')
                ->nullable()
                ->constrained('teaching_assignments')
                ->nullOnDelete();
            $table->foreignId('class_id')
                ->constrained('classes')
                ->cascadeOnDelete();
            $table->foreignId('subject_id')
                ->constrained('subjects')
                ->cascadeOnDelete();
            $table->foreignId('teacher_id')
                ->constrained('teachers')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 1 = Senin .. 6 = Sabtu
            $table->unsignedTinyInteger('period_number')->default(1);
            $table->string('start_time', 5); // HH:MM
            $table->string('end_time', 5);   // HH:MM
            $table->string('room', 60)->nullable();
            $table->timestamps();

            $table->index(['academic_period_id', 'day_of_week', 'class_id'], 'ls_period_day_class_idx');
            $table->index(['academic_period_id', 'day_of_week', 'teacher_id'], 'ls_period_day_teacher_idx');
        });

        Schema::create('attendance_holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('name', 150);
            $table->string('type', 30)->default('madrasah'); // nasional | madrasah | cuti_bersama
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('student_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')
                ->constrained('students')
                ->cascadeOnDelete();
            $table->foreignId('class_id')
                ->nullable()
                ->constrained('classes')
                ->nullOnDelete();
            $table->foreignId('academic_period_id')
                ->nullable()
                ->constrained('academic_periods')
                ->nullOnDelete();
            $table->date('date');
            $table->string('status', 20)->default('hadir'); // hadir | terlambat | sakit | izin | alpa
            $table->timestamp('check_in_at')->nullable();
            $table->timestamp('check_out_at')->nullable();
            $table->string('method', 20)->default('manual'); // qr | manual
            $table->string('note', 255)->nullable();
            $table->foreignId('recorded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'date'], 'sa_student_date_unique');
            $table->index(['date', 'class_id'], 'sa_date_class_idx');
        });

        Schema::create('teacher_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')
                ->constrained('teachers')
                ->cascadeOnDelete();
            $table->foreignId('academic_period_id')
                ->nullable()
                ->constrained('academic_periods')
                ->nullOnDelete();
            $table->date('date');
            $table->string('status', 20)->default('hadir'); // hadir | terlambat | sakit | izin | alpa | dinas_luar
            $table->timestamp('check_in_at')->nullable();
            $table->timestamp('check_out_at')->nullable();
            $table->string('method', 20)->default('manual'); // qr | manual
            $table->string('note', 255)->nullable();
            $table->foreignId('recorded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(['teacher_id', 'date'], 'ta_teacher_date_unique');
            $table->index(['date', 'status'], 'ta_date_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_attendances');
        Schema::dropIfExists('student_attendances');
        Schema::dropIfExists('attendance_holidays');
        Schema::dropIfExists('lesson_schedules');
        Schema::dropIfExists('teaching_assignments');
    }
};
