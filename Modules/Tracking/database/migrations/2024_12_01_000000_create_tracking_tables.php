<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ensure PostGIS is enabled - often handled in a base migration, doing here just in case.
        // DB::statement('CREATE EXTENSION IF NOT EXISTS postgis;');

        Schema::create('locations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('vehicle_id')->index(); // No FK constraint for write speed, or add loosely
            $table->geography('location', subtype: 'POINT', srid: 4326);
            $table->float('speed');
            $table->float('heading');
            $table->timestamp('captured_at')->index();
            $table->timestamps();
            
            // Time-scale optimization: This table would be a Hypertable in TimescaleDB
        });

        Schema::create('geofences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->geography('area', subtype: 'POLYGON', srid: 4326);
            $table->boolean('is_active')->default(true);
            $table->string('type')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('geofences');
        Schema::dropIfExists('locations');
    }
};
