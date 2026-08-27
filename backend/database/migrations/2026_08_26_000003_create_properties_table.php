<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->enum('type', ['home', 'hostel', 'office'])->index();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('country', 100)->nullable();
            $table->char('currency', 3)->default('USD');
            $table->unsignedInteger('occupants')->default(1);
            $table->decimal('area_sqft', 10, 2)->nullable();
            $table->boolean('has_rooms')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['user_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
