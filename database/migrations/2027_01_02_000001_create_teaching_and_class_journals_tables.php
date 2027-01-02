<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teaching_journals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_period_id')->constrained('academic_periods')->cascadeOnDelete();
            $table->foreignId('teaching_assignment_id')->nullable()->constrained('teaching_assignments')->nullOnDelete();
            $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->date('journal_date');
            $table->unsignedSmallInteger('meeting_number')->nullable();
            $table->string('jam_ke', 30)->nullable();
            $table->string('topic', 255);
            $table->text('activities')->nullable();
            $table->string('attendance_summary', 120)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['academic_period_id', 'class_id', 'subject_id', 'journal_date'], 'tj_period_class_subj_date_idx');
            $table->index(['teacher_id', 'journal_date'], 'tj_teacher_date_idx');
        });

        Schema::create('class_journals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_period_id')->constrained('academic_periods')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->date('journal_date');
            $table->string('jam_ke', 30);
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->string('topic', 255);
            $table->boolean('teacher_present')->default(true);
            $table->text('absent_students')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['academic_period_id', 'class_id', 'journal_date'], 'cj_period_class_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_journals');
        Schema::dropIfExists('teaching_journals');
    }
};
