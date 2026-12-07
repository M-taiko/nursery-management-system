<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Extra charges billed beside the plan: registration, activities, bus, meals…
        Schema::create('fee_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->string('name');
            $table->enum('kind', ['registration', 'activity', 'bus', 'meal', 'other']);
            $table->enum('frequency', ['one_time', 'monthly', 'weekly', 'daily'])->default('monthly');
            $table->decimal('amount', 10, 2)->unsigned();
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('child_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('branch_id')->index();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->foreignId('fee_plan_id')->constrained('fee_plans')->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->enum('status', ['active', 'paused', 'expired', 'cancelled'])->default('active');
            $table->decimal('discount_percent', 5, 2)->unsigned()->default(0);
            $table->string('discount_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['child_id', 'status']);
        });

        // Per-child selected add-on items (bus, meals, activities…)
        Schema::create('child_subscription_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_subscription_id')->constrained('child_subscriptions')->cascadeOnDelete();
            $table->foreignId('fee_item_id')->constrained('fee_items')->cascadeOnDelete();
            $table->decimal('amount', 10, 2)->unsigned();
            $table->timestamps();

            $table->unique(['child_subscription_id', 'fee_item_id'], 'child_subscription_item_unique');
        });

        // Itemised invoice lines (plan + add-ons - discounts)
        Schema::create('fee_invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_invoice_id')->constrained('fee_invoices')->cascadeOnDelete();
            $table->string('label');
            $table->enum('kind', ['plan', 'addon', 'discount', 'adjustment']);
            $table->decimal('amount', 10, 2);
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_invoice_lines');
        Schema::dropIfExists('child_subscription_items');
        Schema::dropIfExists('child_subscriptions');
        Schema::dropIfExists('fee_items');
    }
};
