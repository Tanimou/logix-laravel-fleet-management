<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('leasingcontracts', function (Blueprint $table) {
            // Common fields
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('periodicity')->nullable();
            $table->string('location_type')->nullable();
            $table->string('contract_option')->nullable();
            
            // Fixed rent fields
            $table->decimal('fixed_rent_amount', 15, 2)->nullable();
            
            // Usage-based rent fields
            $table->decimal('base_rent_amount', 15, 2)->nullable();
            $table->decimal('cost_per_km', 15, 2)->nullable();
            
            // Revenue-based rent fields
            $table->decimal('revenue_percentage', 5, 2)->nullable();
            $table->decimal('minimum_guaranteed_rent', 15, 2)->nullable();
            
            // Financial advance fields
            $table->decimal('financed_amount', 15, 2)->nullable();
            $table->integer('months_count')->nullable();
            $table->decimal('annual_interest_rate', 5, 2)->nullable();
        });
    }

    public function down()
    {
        Schema::table('leasingcontracts', function (Blueprint $table) {
            $table->dropColumn([
                'start_date',
                'end_date',
                'periodicity',
                'location_type',
                'contract_option',
                'fixed_rent_amount',
                'base_rent_amount',
                'cost_per_km',
                'revenue_percentage',
                'minimum_guaranteed_rent',
                'financed_amount',
                'months_count',
                'annual_interest_rate',
            ]);
        });
    }
};
