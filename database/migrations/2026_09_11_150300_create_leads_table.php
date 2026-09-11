<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('stage', 20)->default('new');
            $table->string('source', 20);
            $table->text('notes')->nullable();
            $table->string('lost_reason')->nullable();
            $table->timestamp('stage_changed_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['assigned_to', 'stage']);
            $table->index('stage');
            $table->index('closed_at');
        });

        // Append-only audit trail; the funnel report is built from it.
        Schema::create('lead_stage_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->string('from_stage', 20)->nullable();
            $table->string('to_stage', 20);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('changed_at');

            $table->index(['to_stage', 'lead_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_stage_changes');
        Schema::dropIfExists('leads');
    }
};
