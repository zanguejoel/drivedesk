<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('vehicle_description', 120);
            $table->string('vin', 17)->nullable();
            $table->string('service_type', 30);
            $table->dateTime('scheduled_at');
            $table->unsignedSmallInteger('duration_minutes')->default(60);
            // Denormalised end time keeps the overlap check a plain, index-friendly range query.
            $table->dateTime('ends_at');
            $table->string('status', 16)->default('scheduled');
            $table->decimal('labor_hours', 5, 2)->default(0);
            $table->decimal('labor_rate', 8, 2)->default(0);
            $table->decimal('parts_cost', 10, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['scheduled_at', 'status']);
            $table->index(['technician_id', 'scheduled_at', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_appointments');
    }
};
