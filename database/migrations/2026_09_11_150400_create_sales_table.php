<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            // Unique: a unit can only be sold once — the DB enforces what SaleRecorder checks.
            $table->foreignId('vehicle_id')->unique()->constrained();
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('salesperson_id')->constrained('users');
            $table->foreignId('lead_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->decimal('sale_price', 10, 2);
            $table->decimal('trade_in_value', 10, 2)->default(0);
            $table->decimal('down_payment', 10, 2)->default(0);
            $table->unsignedSmallInteger('finance_term_months')->nullable();
            $table->decimal('finance_apr', 5, 3)->nullable();
            $table->date('sold_at');
            $table->timestamps();

            $table->index(['sold_at', 'salesperson_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
