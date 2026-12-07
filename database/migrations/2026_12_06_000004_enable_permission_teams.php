<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Turns on the Spatie Permission "teams" feature using tenant_id as the
     * team key, so each nursery (tenant) owns its own roles. On databases
     * created after the switch the permission tables already carry the team
     * columns (spatie's own migration reads the config), so every step here
     * is guarded; this migration matters when upgrading an older deployment.
     */
    public function up(): void
    {
        $key = 'tenant_id';

        foreach (['roles', 'model_has_roles', 'model_has_permissions'] as $table) {
            if (! Schema::hasColumn($table, $key)) {
                Schema::table($table, function (Blueprint $t) use ($table, $key) {
                    $t->unsignedBigInteger($key)->nullable();
                    $t->index($key, "{$table}_{$key}_index");
                });
            }
        }

        // Legacy single-nursery databases: scope existing roles to the first
        // tenant so role checks keep resolving after the team key appears.
        $legacyTenant = DB::table('tenants')->orderBy('id')->value('id');
        if ($legacyTenant) {
            foreach (['roles', 'model_has_roles', 'model_has_permissions'] as $table) {
                DB::table($table)->whereNull($key)->update([$key => $legacyTenant]);
            }
        }
    }

    public function down(): void
    {
        $key = 'tenant_id';

        foreach (['roles', 'model_has_roles', 'model_has_permissions'] as $table) {
            if (Schema::hasColumn($table, $key)) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn($key));
            }
        }
    }
};
