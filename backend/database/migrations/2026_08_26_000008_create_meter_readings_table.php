<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meter_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->date('reading_date');
            $table->decimal('reading_value', 12, 2);
            $table->decimal('previous_value', 12, 2)->nullable();
            $table->decimal('consumed_kwh', 12, 3)->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index(['property_id', 'reading_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meter_readings');
    }
};
