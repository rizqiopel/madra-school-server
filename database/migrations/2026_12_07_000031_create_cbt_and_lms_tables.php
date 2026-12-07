<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_banks', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->foreignId('subject_id')
                ->constrained('subjects')
                ->cascadeOnDelete();
            $table->string('grade_level', 20)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['subject_id', 'grade_level']);
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_bank_id')
                ->constrained('question_banks')
                ->cascadeOnDelete();
            $table->string('type', 30)->default('multiple_choice'); // multiple_choice | true_false | essay
            $table->text('question_text');
            $table->json('options_json')->nullable(); // [{key: 'A', text: '...'}, ...]
            $table->text('correct_answer')->nullable();
            $table->unsignedSmallInteger('points')->default(1);
            $table->unsignedInteger('order_index')->default(0);
            $table->timestamps();

            $table->index(['question_bank_id', 'order_index']);
        });

        Schema::create('cbt_exams', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->foreignId('academic_period_id')
                ->nullable()
                ->constrained('academic_periods')
                ->nullOnDelete();
            $table->foreignId('question_bank_id')
                ->constrained('question_banks')
                ->cascadeOnDelete();
            $table->foreignId('subject_id')
                ->constrained('subjects')
                ->cascadeOnDelete();
            $table->foreignId('class_id')
                ->nullable()
                ->constrained('classes')
                ->nullOnDelete();
            $table->unsignedSmallInteger('duration_minutes')->default(60);
            $table->dateTime('start_at')->nullable();
            $table->dateTime('end_at')->nullable();
            $table->string('token', 20)->nullable();
            $table->boolean('shuffle_questions')->default(true);
            $table->boolean('shuffle_options')->default(false);
            $table->boolean('show_result_immediately')->default(true);
            $table->unsignedTinyInteger('max_tab_switches')->default(3);
            $table->string('status', 20)->default('draft'); // draft | published | closed
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'class_id']);
        });

        Schema::create('cbt_exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cbt_exam_id')
                ->constrained('cbt_exams')
                ->cascadeOnDelete();
            $table->foreignId('student_id')
                ->constrained('students')
                ->cascadeOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('submitted_at')->nullable();
            $table->json('question_order_json')->nullable();
            $table->string('status', 20)->default('in_progress'); // in_progress | submitted | graded
            $table->decimal('auto_score', 8, 2)->default(0);
            $table->decimal('manual_score', 8, 2)->default(0);
            $table->decimal('total_score', 8, 2)->default(0);
            $table->unsignedSmallInteger('tab_switch_count')->default(0);
            $table->json('violation_logs_json')->nullable();
            $table->timestamps();

            $table->unique(['cbt_exam_id', 'student_id'], 'cbt_attempt_exam_student_unique');
        });

        Schema::create('cbt_exam_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')
                ->constrained('cbt_exam_attempts')
                ->cascadeOnDelete();
            $table->foreignId('question_id')
                ->constrained('questions')
                ->cascadeOnDelete();
            $table->text('answer_text')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->decimal('score_awarded', 8, 2)->nullable();
            $table->timestamps();

            $table->unique(['attempt_id', 'question_id'], 'cbt_answer_attempt_question_unique');
        });

        Schema::create('lms_materials', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->foreignId('academic_period_id')
                ->nullable()
                ->constrained('academic_periods')
                ->nullOnDelete();
            $table->foreignId('subject_id')
                ->constrained('subjects')
                ->cascadeOnDelete();
            $table->foreignId('class_id')
                ->nullable()
                ->constrained('classes')
                ->nullOnDelete();
            $table->text('content')->nullable();
            $table->string('file_path', 255)->nullable();
            $table->string('file_name', 255)->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['subject_id', 'class_id']);
        });

        Schema::create('lms_assignments', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->foreignId('academic_period_id')
                ->nullable()
                ->constrained('academic_periods')
                ->nullOnDelete();
            $table->foreignId('subject_id')
                ->constrained('subjects')
                ->cascadeOnDelete();
            $table->foreignId('class_id')
                ->nullable()
                ->constrained('classes')
                ->nullOnDelete();
            $table->text('instructions');
            $table->dateTime('due_at')->nullable();
            $table->unsignedSmallInteger('max_score')->default(100);
            $table->string('attachment_path', 255)->nullable();
            $table->string('attachment_name', 255)->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['subject_id', 'class_id']);
        });

        Schema::create('lms_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')
                ->constrained('lms_assignments')
                ->cascadeOnDelete();
            $table->foreignId('student_id')
                ->constrained('students')
                ->cascadeOnDelete();
            $table->text('submission_text')->nullable();
            $table->string('file_path', 255)->nullable();
            $table->string('file_name', 255)->nullable();
            $table->timestamp('submitted_at');
            $table->decimal('score', 6, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->foreignId('graded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();

            $table->unique(['assignment_id', 'student_id'], 'lms_sub_assignment_student_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_submissions');
        Schema::dropIfExists('lms_assignments');
        Schema::dropIfExists('lms_materials');
        Schema::dropIfExists('cbt_exam_answers');
        Schema::dropIfExists('cbt_exam_attempts');
        Schema::dropIfExists('cbt_exams');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('question_banks');
    }
};
