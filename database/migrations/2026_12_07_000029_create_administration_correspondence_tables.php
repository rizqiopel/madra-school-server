<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_classifications', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('letter_templates', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 150);
            $table->string('category', 50)->default('umum');
            $table->foreignId('classification_id')
                ->nullable()
                ->constrained('letter_classifications')
                ->nullOnDelete();
            $table->string('subject_template', 255);
            $table->longText('body_template');
            $table->json('variables_json')->nullable();
            $table->boolean('is_service_available')->default(false);
            $table->string('target_role', 30)->default('all');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('incoming_letters', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('agenda_sequence');
            $table->unsignedSmallInteger('agenda_year');
            $table->string('agenda_number', 60)->unique();
            $table->string('letter_number', 120);
            $table->date('letter_date');
            $table->date('received_date');
            $table->string('sender', 200);
            $table->string('subject', 255);
            $table->text('summary')->nullable();
            $table->string('urgency', 20)->default('biasa');
            $table->foreignId('classification_id')
                ->nullable()
                ->constrained('letter_classifications')
                ->nullOnDelete();
            $table->string('status', 30)->default('baru');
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

            $table->unique(['agenda_year', 'agenda_sequence']);
            $table->index(['received_date', 'status']);
        });

        Schema::create('letter_dispositions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incoming_letter_id')
                ->constrained('incoming_letters')
                ->cascadeOnDelete();
            $table->foreignId('from_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('to_user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->text('instruction');
            $table->string('urgency', 20)->default('biasa');
            $table->date('due_date')->nullable();
            $table->string('status', 20)->default('pending');
            $table->text('completion_note')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['to_user_id', 'status']);
        });

        Schema::create('outgoing_letters', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('sequence_number')->nullable();
            $table->unsignedSmallInteger('sequence_year')->nullable();
            $table->string('letter_number', 120)->nullable()->unique();
            $table->date('letter_date');
            $table->foreignId('classification_id')
                ->nullable()
                ->constrained('letter_classifications')
                ->nullOnDelete();
            $table->foreignId('template_id')
                ->nullable()
                ->constrained('letter_templates')
                ->nullOnDelete();
            $table->string('recipient', 255);
            $table->string('subject', 255);
            $table->longText('body_html');
            $table->json('metadata_json')->nullable();
            $table->string('status', 20)->default('draft');
            $table->string('signed_by_name', 150)->nullable();
            $table->string('signed_by_nip', 50)->nullable();
            $table->string('signed_by_title', 100)->nullable();
            $table->string('verification_token', 64)->nullable()->unique();
            $table->string('attachment_path', 255)->nullable();
            $table->string('attachment_name', 255)->nullable();
            $table->foreignId('archive_document_id')
                ->nullable()
                ->constrained('documents')
                ->nullOnDelete();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['sequence_year', 'sequence_number']);
            $table->index(['letter_date', 'status']);
        });

        Schema::create('letter_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number', 60)->unique();
            $table->foreignId('template_id')
                ->constrained('letter_templates')
                ->cascadeOnDelete();
            $table->foreignId('requester_user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('student_id')
                ->nullable()
                ->constrained('students')
                ->nullOnDelete();
            $table->foreignId('teacher_id')
                ->nullable()
                ->constrained('teachers')
                ->nullOnDelete();
            $table->text('purpose');
            $table->json('payload_json')->nullable();
            $table->string('status', 20)->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->foreignId('processed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->foreignId('outgoing_letter_id')
                ->nullable()
                ->constrained('outgoing_letters')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['requester_user_id', 'status']);
        });

        Schema::create('school_agendas', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('category', 30)->default('kegiatan_madrasah');
            $table->dateTime('start_at');
            $table->dateTime('end_at')->nullable();
            $table->string('location', 200)->nullable();
            $table->foreignId('pic_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->text('description')->nullable();
            $table->string('visibility', 20)->default('all');
            $table->foreignId('incoming_letter_id')
                ->nullable()
                ->constrained('incoming_letters')
                ->nullOnDelete();
            $table->foreignId('outgoing_letter_id')
                ->nullable()
                ->constrained('outgoing_letters')
                ->nullOnDelete();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['start_at', 'visibility']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_agendas');
        Schema::dropIfExists('letter_requests');
        Schema::dropIfExists('outgoing_letters');
        Schema::dropIfExists('letter_dispositions');
        Schema::dropIfExists('incoming_letters');
        Schema::dropIfExists('letter_templates');
        Schema::dropIfExists('letter_classifications');
    }
};
