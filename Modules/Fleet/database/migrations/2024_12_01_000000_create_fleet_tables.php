<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_types', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->decimal('capacity_kg', 10, 2);
            $table->decimal('capacity_m3', 10, 2);
            $table->string('required_license_type')->nullable();
            $table->jsonb('meta_data')->nullable();
            $table->timestamps();
        });

        Schema::create('vehicles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('vehicle_type_id')->constrained('vehicle_types')->cascadeOnDelete();
            $table->string('vin', 17)->unique();
            $table->string('license_plate', 20)->unique();
            $table->string('status')->default('available');
            $table->integer('current_odometer')->default(0);
            $table->integer('fuel_level')->default(100);
            $table->date('purchase_date')->nullable();
            $table->jsonb('meta_data')->nullable();
            $table->timestamps();
        });

        Schema::create('maintenance_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->string('type');
            $table->text('description');
            $table->decimal('cost', 10, 2);
            $table->timestamp('performed_at');
            $table->integer('odometer_at_service');
            $table->timestamps();
        });

        Schema::create('fuel_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->decimal('liters', 8, 2);
            $table->decimal('cost', 10, 2);
            $table->integer('odometer');
            $table->string('station_name')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_logs');
        Schema::dropIfExists('maintenance_records');
        Schema::dropIfExists('vehicles');
        Schema::dropIfExists('vehicle_types');
    }
};
