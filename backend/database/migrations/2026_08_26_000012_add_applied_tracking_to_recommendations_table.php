<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recommendations', function (Blueprint $table) {
            $table->timestamp('applied_at')->nullable()->after('generated_at');
            $table->decimal('applied_savings_kwh', 10, 2)->nullable()->after('estimated_monthly_savings_kwh');
            $table->decimal('applied_savings_money', 10, 2)->nullable()->after('applied_savings_kwh');
            $table->char('currency', 3)->nullable()->after('applied_savings_money');
            $table->decimal('co2_kg_saved', 10, 2)->nullable()->after('currency');
        });
    }

    public function down(): void
    {
        Schema::table('recommendations', function (Blueprint $table) {
            $table->dropColumn(['applied_at', 'applied_savings_kwh', 'applied_savings_money', 'currency', 'co2_kg_saved']);
        });
    }
};
