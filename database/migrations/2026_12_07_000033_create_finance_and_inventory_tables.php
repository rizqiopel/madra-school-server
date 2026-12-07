<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_funds', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('type', 30)->default('operasional'); // bos | komite | spp | operasional | infaq
            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('finance_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fund_id')
                ->constrained('finance_funds')
                ->cascadeOnDelete();
            $table->foreignId('academic_period_id')
                ->nullable()
                ->constrained('academic_periods')
                ->nullOnDelete();
            $table->string('type', 20); // income | expense
            $table->string('category', 100);
            $table->date('transaction_date');
            $table->decimal('amount', 15, 2);
            $table->string('reference_number', 80)->nullable();
            $table->text('description');
            $table->string('receipt_path', 255)->nullable();
            $table->string('receipt_name', 255)->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['fund_id', 'transaction_date']);
            $table->index(['type', 'transaction_date']);
        });

        Schema::create('student_fee_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->decimal('default_amount', 15, 2)->default(0);
            $table->string('frequency', 20)->default('monthly'); // monthly | once | annual
            $table->foreignId('default_fund_id')
                ->nullable()
                ->constrained('finance_funds')
                ->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('student_bills', function (Blueprint $table) {
            $table->id();
            $table->string('bill_number', 60)->unique();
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
            $table->foreignId('fee_type_id')
                ->constrained('student_fee_types')
                ->cascadeOnDelete();
            $table->string('billing_month', 20)->nullable(); // YYYY-MM or label
            $table->string('title', 200);
            $table->decimal('amount', 15, 2);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->date('due_date')->nullable();
            $table->string('status', 20)->default('unpaid'); // unpaid | partial | paid
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['student_id', 'status']);
            $table->index(['class_id', 'billing_month']);
        });

        Schema::create('student_payments', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_number', 60)->unique();
            $table->foreignId('bill_id')
                ->constrained('student_bills')
                ->cascadeOnDelete();
            $table->foreignId('student_id')
                ->constrained('students')
                ->cascadeOnDelete();
            $table->date('payment_date');
            $table->decimal('amount', 15, 2);
            $table->string('method', 30)->default('tunai'); // tunai | transfer
            $table->string('note', 255)->nullable();
            $table->foreignId('finance_transaction_id')
                ->nullable()
                ->constrained('finance_transactions')
                ->nullOnDelete();
            $table->foreignId('received_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['payment_date', 'student_id']);
        });

        Schema::create('inventory_locations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('building', 100)->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 200);
            $table->string('category', 80)->default('peralatan');
            $table->foreignId('location_id')
                ->nullable()
                ->constrained('inventory_locations')
                ->nullOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->string('unit', 30)->default('unit');
            $table->string('condition', 30)->default('baik'); // baik | rusak_ringan | rusak_berat
            $table->unsignedSmallInteger('acquisition_year')->nullable();
            $table->string('funding_source', 80)->nullable();
            $table->decimal('unit_value', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['location_id', 'condition']);
        });

        Schema::create('inventory_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')
                ->constrained('inventory_items')
                ->cascadeOnDelete();
            $table->foreignId('borrower_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('borrower_name', 150);
            $table->unsignedInteger('quantity')->default(1);
            $table->date('borrowed_at');
            $table->date('due_at')->nullable();
            $table->date('returned_at')->nullable();
            $table->string('status', 20)->default('borrowed'); // borrowed | returned
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['item_id', 'status']);
        });

        Schema::create('inventory_maintenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')
                ->constrained('inventory_items')
                ->cascadeOnDelete();
            $table->date('maintenance_date');
            $table->string('description', 255);
            $table->decimal('cost', 15, 2)->default(0);
            $table->string('vendor', 150)->nullable();
            $table->string('condition_after', 30)->default('baik');
            $table->foreignId('recorded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_maintenances');
        Schema::dropIfExists('inventory_loans');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('inventory_locations');
        Schema::dropIfExists('student_payments');
        Schema::dropIfExists('student_bills');
        Schema::dropIfExists('student_fee_types');
        Schema::dropIfExists('finance_transactions');
        Schema::dropIfExists('finance_funds');
    }
};
