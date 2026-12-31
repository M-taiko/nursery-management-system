<?php

use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(RolesAndPermissionsSeeder::class)->seedPermissions();

        Role::query()->whereIn('name', ['Admin', 'Manager'])->get()
            ->each(fn (Role $role) => $role->givePermissionTo(['manage child photos', 'message guardians', 'manage nursery posts']));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
    }
};
