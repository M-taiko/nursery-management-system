<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Plain unsignedBigInteger columns (no FK constraints) so the same migration
     * runs against a fresh SQLite dev database and an existing MySQL deployment.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->boolean('is_super_admin')->default(false);
            $table->string('job_title')->nullable();
            $table->date('hire_date')->nullable();
            $table->decimal('base_salary', 10, 2)->unsigned()->nullable();
            $table->string('national_id', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'tenant_id', 'branch_id', 'is_super_admin',
                'job_title', 'hire_date', 'base_salary', 'national_id',
            ]);
        });
    }
};
