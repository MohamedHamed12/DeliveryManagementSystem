<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Users table is usually created by default Laravel migration, 
        // but since we are modifying structure, we might need to adjust or create here if not exists.
        // Assuming Standard Laravel User migration runs first.
        
        Schema::create('driver_profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('license_number')->unique();
            $table->date('license_expiry');
            $table->string('status')->default('active'); // active, suspended, leave
            $table->integer('years_experience')->default(0);
            $table->uuid('current_vehicle_id')->nullable(); 
            // We can't constrain 'current_vehicle_id' yet as Fleet table might not exist in migration order.
            // Best practice: Add foreign key in a separate migration or ensure order. 
            // For now, we leave it unconstrained at DB level or add constraint in Fleet module.
            $table->timestamps();
        });

        Schema::create('driver_shifts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('driver_id')->constrained('users');
            $table->uuid('vehicle_id'); // No FK constraint yet to decouple
            $table->timestamp('start_at');
            $table->timestamp('end_at')->nullable();
            $table->integer('start_odometer');
            $table->integer('end_odometer')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_shifts');
        Schema::dropIfExists('driver_profiles');
    }
};
