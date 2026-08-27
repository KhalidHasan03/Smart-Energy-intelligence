<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('appliance_id')->nullable()->constrained()->nullOnDelete();
            $table->string('rule_key')->index();
            $table->string('title');
            $table->text('body');
            $table->string('category')->nullable();
            $table->decimal('estimated_monthly_savings_kwh', 10, 2)->default(0);
            $table->enum('priority', ['low', 'medium', 'high'])->default('medium');
            $table->enum('status', ['new', 'viewed', 'dismissed', 'completed'])->default('new')->index();
            $table->timestamp('generated_at')->index();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['property_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recommendations');
    }
};
