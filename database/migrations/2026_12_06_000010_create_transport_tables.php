<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bus_routes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('branch_id')->index();
            $table->string('name');
            $table->string('vehicle_plate', 30)->nullable();
            $table->unsignedSmallInteger('capacity')->default(14);
            $table->foreignId('driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('supervisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('driver_phone', 30)->nullable();
            $table->string('supervisor_phone', 30)->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('route_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bus_route_id')->constrained('bus_routes')->cascadeOnDelete();
            $table->string('name');
            $table->string('area')->nullable();
            $table->time('morning_time')->nullable();
            $table->time('evening_time')->nullable();
            $table->unsignedSmallInteger('stop_order');
            $table->timestamps();

            $table->unique(['bus_route_id', 'stop_order'], 'route_stop_order_unique');
        });

        // Which child rides which route (and at which stop)
        Schema::create('child_route_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->foreignId('bus_route_id')->constrained('bus_routes')->cascadeOnDelete();
            $table->foreignId('route_stop_id')->nullable()->constrained('route_stops')->nullOnDelete();
            $table->enum('direction', ['both', 'morning', 'evening'])->default('both');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['child_id', 'bus_route_id'], 'child_route_unique');
        });

        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('branch_id')->index();
            $table->foreignId('bus_route_id')->constrained('bus_routes')->cascadeOnDelete();
            $table->date('trip_date');
            $table->enum('direction', ['morning', 'evening']);
            $table->enum('status', ['scheduled', 'in_progress', 'completed', 'cancelled'])->default('scheduled');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->foreignId('supervisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['bus_route_id', 'trip_date', 'direction'], 'trip_route_day_unique');
        });

        Schema::create('trip_passengers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained('trips')->cascadeOnDelete();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->foreignId('route_stop_id')->nullable()->constrained('route_stops')->nullOnDelete();
            $table->enum('status', ['waiting', 'picked', 'dropped'])->default('waiting');
            $table->timestamp('picked_at')->nullable();
            $table->timestamp('dropped_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['trip_id', 'child_id'], 'trip_child_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_passengers');
        Schema::dropIfExists('trips');
        Schema::dropIfExists('child_route_assignments');
        Schema::dropIfExists('route_stops');
        Schema::dropIfExists('bus_routes');
    }
};
