<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('vin', 17)->unique();
            $table->string('stock_number', 12)->unique();
            $table->unsignedSmallInteger('year');
            $table->string('make', 40);
            $table->string('model', 60);
            $table->string('trim', 60)->nullable();
            $table->string('body_type', 20);
            $table->string('fuel_type', 20);
            $table->string('condition', 12);
            $table->string('exterior_color', 30)->nullable();
            $table->unsignedInteger('mileage')->default(0);
            $table->decimal('cost', 10, 2);
            $table->decimal('list_price', 10, 2);
            $table->string('status', 12)->default('available');
            $table->date('stocked_at');
            $table->timestamps();
            $table->softDeletes();

            // Inventory screens filter by status + make and sort by price / age.
            $table->index(['status', 'make']);
            $table->index('list_price');
            $table->index('stocked_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
