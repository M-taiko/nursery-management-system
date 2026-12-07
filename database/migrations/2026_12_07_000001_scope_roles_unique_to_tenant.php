<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Databases created before the teams feature keep Spatie's legacy unique
     * on roles (name, guard_name) — without the tenant key. With roles now
     * owned per tenant, seeding the first tenant's roles collides with the
     * dormant legacy rows ("Duplicate entry 'Admin-web'"). Converge those
     * databases to the team-scoped unique; fresh databases already have it
     * and are left untouched.
     */
    public function up(): void
    {
        if ($this->uniqueIndex('roles', ['name', 'guard_name']) === null) {
            return;
        }

        Schema::table('roles', function (Blueprint $table) {
            $table->dropUnique('roles_name_guard_name_unique');
        });

        if ($this->uniqueIndex('roles', ['tenant_id', 'name', 'guard_name']) === null) {
            Schema::table('roles', function (Blueprint $table) {
                $table->unique(['tenant_id', 'name', 'guard_name']);
            });
        }
    }

    public function down(): void
    {
        if ($this->uniqueIndex('roles', ['tenant_id', 'name', 'guard_name']) !== null) {
            Schema::table('roles', function (Blueprint $table) {
                $table->dropUnique('roles_tenant_id_name_guard_name_unique');
            });
        }

        if ($this->uniqueIndex('roles', ['name', 'guard_name']) === null) {
            Schema::table('roles', function (Blueprint $table) {
                $table->unique(['name', 'guard_name']);
            });
        }
    }

    /** The name of the unique index covering exactly these columns, or null. */
    private function uniqueIndex(string $table, array $columns): ?string
    {
        $columns = array_values($columns);

        if (DB::connection()->getDriverName() === 'sqlite') {
            foreach (DB::select("PRAGMA index_list({$table})") as $index) {
                if (! $index->unique) {
                    continue;
                }
                $covered = array_map(
                    fn (object $column) => $column->name,
                    DB::select("PRAGMA index_info({$index->name})"),
                );

                if ($covered === $columns) {
                    return $index->name;
                }
            }

            return null;
        }

        $indexes = DB::select(
            'SELECT index_name, GROUP_CONCAT(column_name ORDER BY seq_in_index) AS columns
             FROM information_schema.statistics
             WHERE table_schema = DATABASE() AND table_name = ? AND non_unique = 0
             GROUP BY index_name',
            [$table],
        );

        foreach ($indexes as $index) {
            if (explode(',', $index->columns) === $columns) {
                return $index->index_name;
            }
        }

        return null;
    }
};
