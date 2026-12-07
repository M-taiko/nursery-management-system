<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds tenant/branch columns to the existing domain tables and backfills a
     * default tenant + branch for rows created before multi-tenancy (so an
     * already-deployed single-nursery database keeps working after upgrade).
     */
    public function up(): void
    {
        // Tenant-wide catalogue tables
        Schema::table('stages', fn (Blueprint $t) => $t->unsignedBigInteger('tenant_id')->nullable()->index());
        Schema::table('subjects', fn (Blueprint $t) => $t->unsignedBigInteger('tenant_id')->nullable()->index());

        // Branch-scoped operational tables
        foreach (['classrooms', 'children', 'daily_evaluations', 'child_photos', 'behavior_records', 'fee_invoices'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->unsignedBigInteger('tenant_id')->nullable()->index();
                $t->unsignedBigInteger('branch_id')->nullable()->index();
            });
        }

        Schema::table('fee_plans', function (Blueprint $t) {
            $t->unsignedBigInteger('tenant_id')->nullable()->index();
            $t->unsignedBigInteger('branch_id')->nullable()->index();
            $t->string('attendance_type', 20)->default('full_day');
            // Plans may be stage-specific or apply to the whole nursery.
            $t->foreignId('stage_id')->nullable()->change();
        });

        Schema::table('payments', fn (Blueprint $t) => $t->unsignedBigInteger('tenant_id')->nullable()->index());

        Schema::table('children', function (Blueprint $t) {
            $t->string('pickup_code', 12)->nullable()->unique();
        });

        Schema::table('fee_invoices', function (Blueprint $t) {
            $t->string('period', 7)->nullable()->index();
        });

        $this->backfillLegacyRows();
    }

    private function backfillLegacyRows(): void
    {
        if (Schema::hasTable('children') && DB::table('children')->count() > 0 && DB::table('children')->whereNull('tenant_id')->exists()) {
            $now = now();
            $tenantId = DB::table('tenants')->insertGetId([
                'name' => 'Nursery', 'slug' => 'nursery-' . $now->format('YmdHis'),
                'locale' => 'ar', 'currency' => 'EGP', 'sibling_discount_percent' => 0,
                'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $branchId = DB::table('branches')->insertGetId([
                'tenant_id' => $tenantId, 'name' => 'Main Branch', 'code' => 'MAIN',
                'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);

            foreach (['stages', 'subjects', 'classrooms', 'children', 'daily_evaluations', 'child_photos', 'behavior_records', 'fee_invoices', 'fee_plans', 'payments'] as $table) {
                DB::table($table)->whereNull('tenant_id')->update(['tenant_id' => $tenantId]);
            }
            foreach (['classrooms', 'children', 'daily_evaluations', 'child_photos', 'behavior_records', 'fee_invoices'] as $table) {
                DB::table($table)->whereNull('branch_id')->update(['branch_id' => $branchId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('stages', fn (Blueprint $t) => $t->dropIndex(['tenant_id']));
        Schema::table('subjects', fn (Blueprint $t) => $t->dropIndex(['tenant_id']));

        foreach (['classrooms', 'children', 'daily_evaluations', 'child_photos', 'behavior_records', 'fee_invoices'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropIndex(['tenant_id']);
                $t->dropIndex(['branch_id']);
            });
        }

        Schema::table('fee_plans', function (Blueprint $t) {
            $t->dropIndex(['tenant_id']);
            $t->dropIndex(['branch_id']);
            $t->dropColumn('attendance_type');
        });
        Schema::table('payments', fn (Blueprint $t) => $t->dropIndex(['tenant_id']));
        Schema::table('children', fn (Blueprint $t) => $t->dropUnique(['pickup_code']));
        Schema::table('fee_invoices', fn (Blueprint $t) => $t->dropIndex(['period']));
    }
};
