<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per child per day: meals, nap and general care notes
        Schema::create('daily_care_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('branch_id')->index();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->date('care_date');
            $table->string('breakfast')->nullable();
            $table->enum('breakfast_rating', ['all', 'most', 'some', 'none'])->nullable();
            $table->string('lunch')->nullable();
            $table->enum('lunch_rating', ['all', 'most', 'some', 'none'])->nullable();
            $table->string('snack')->nullable();
            $table->enum('snack_rating', ['all', 'most', 'some', 'none'])->nullable();
            $table->time('nap_start')->nullable();
            $table->time('nap_end')->nullable();
            $table->enum('nap_quality', ['good', 'fair', 'poor'])->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['child_id', 'care_date'], 'daily_care_day_unique');
        });

        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('branch_id')->index();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->date('incident_date');
            $table->enum('type', ['injury', 'illness', 'accident', 'other']);
            $table->enum('severity', ['minor', 'moderate', 'severe']);
            $table->string('location')->nullable();
            $table->text('description');
            $table->text('action_taken')->nullable();
            $table->boolean('parent_notified')->default(false);
            $table->foreignId('recorded_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['branch_id', 'incident_date']);
        });

        Schema::create('medications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('branch_id')->index();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->string('name');
            $table->string('dose')->nullable();
            $table->string('times')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('instructions')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medications');
        Schema::dropIfExists('incidents');
        Schema::dropIfExists('daily_care_logs');
    }
};
