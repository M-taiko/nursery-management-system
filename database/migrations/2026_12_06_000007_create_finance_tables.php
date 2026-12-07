<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('branch_id')->index();
            $table->string('number', 20)->unique();
            $table->enum('category', ['rent', 'utilities', 'salaries', 'supplies', 'maintenance', 'marketing', 'transport', 'other']);
            $table->decimal('amount', 10, 2)->unsigned();
            $table->date('expense_date');
            $table->string('paid_to')->nullable();
            $table->enum('payment_method', ['cash', 'bank_transfer', 'card', 'online'])->default('cash');
            $table->string('reference')->nullable();
            $table->text('description')->nullable();
            $table->string('attachment_path')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['branch_id', 'expense_date']);
            $table->index('category');
        });

        // سندات القبض والصرف — receipt and payment vouchers
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('branch_id')->index();
            $table->string('number', 20)->unique();
            $table->enum('type', ['receipt', 'payment']);
            $table->decimal('amount', 10, 2)->unsigned();
            $table->date('voucher_date');
            $table->string('party_name');
            $table->enum('payment_method', ['cash', 'bank_transfer', 'card', 'online'])->default('cash');
            $table->string('reference')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('fee_invoice_id')->nullable()->constrained('fee_invoices')->nullOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['branch_id', 'voucher_date']);
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('expenses');
    }
};
