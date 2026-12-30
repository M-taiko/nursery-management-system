<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A manual invoice (a one-off charge) is not always tied to a subscription plan.
        Schema::table('fee_invoices', function (Blueprint $table) {
            $table->foreignId('fee_plan_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('fee_invoices', function (Blueprint $table) {
            $table->foreignId('fee_plan_id')->nullable(false)->change();
        });
    }
};
