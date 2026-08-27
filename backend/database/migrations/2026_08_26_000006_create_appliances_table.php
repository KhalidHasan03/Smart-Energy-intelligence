<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appliances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('appliance_category_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->decimal('wattage', 10, 2);
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->decimal('avg_hours_per_day', 5, 2)->default(1);
            $table->unsignedSmallInteger('purchase_year')->nullable();
            $table->unsignedTinyInteger('star_rating')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['property_id', 'is_active']);
            $table->index('appliance_category_id');
            $table->index('room_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appliances');
    }
};
