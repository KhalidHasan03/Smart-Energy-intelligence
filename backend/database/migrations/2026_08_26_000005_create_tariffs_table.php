<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tariffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->decimal('rate_per_kwh', 10, 4);
            $table->decimal('service_charge', 10, 2)->default(0);
            $table->char('currency', 3)->default('USD');
            $table->date('effective_from');
            $table->timestamps();

            $table->unique(['property_id', 'effective_from']);
            $table->index('effective_from');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tariffs');
    }
};
