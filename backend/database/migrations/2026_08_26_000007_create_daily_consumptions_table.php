<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_consumptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->decimal('total_kwh', 12, 3)->default(0);
            $table->decimal('total_cost', 14, 2)->default(0);
            $table->enum('source', ['appliance_estimate', 'meter_reading'])->default('appliance_estimate');
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['property_id', 'date']);
            $table->index(['property_id', 'date', 'total_kwh']);
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_consumptions');
    }
};
