<?php

use App\Models\Tenant;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Migrations\Migration;

/*
 * Brings every nursery's roles in line with their definitions. Production is
 * released with `migrate` alone (seeding is forbidden on the server), so a
 * change to what a role may do reaches it only through a migration.
 *
 * This one carries: Teacher and Supervisor no longer read invoices; Teacher
 * and Supervisor may open "my classrooms" (the new "view classrooms" permission).
 */
return new class extends Migration
{
    public function up(): void
    {
        $seeder = app(RolesAndPermissionsSeeder::class);
        $seeder->seedPermissions();

        Tenant::withTrashed()->each(fn (Tenant $tenant) => $seeder->seedRolesFor($tenant));
    }

    public function down(): void
    {
        // Roles keep their current definition: the previous one only removed access.
    }
};
