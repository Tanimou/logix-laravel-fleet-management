<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add index on leasingcontracts for start_date and end_date
        Schema::table('leasingcontracts', function (Blueprint $table) {
            $table->index(['start_date', 'end_date'], 'idx_leasing_contracts_dates');
        });

        // Add index on rent_payments for due_date
        Schema::table('rent_payments', function (Blueprint $table) {
            $table->index('due_date', 'idx_rent_payments_due_date');
        });

        // Add index on rent_payments for status
        Schema::table('rent_payments', function (Blueprint $table) {
            $table->index('status', 'idx_rent_payments_status');
        });

        // Add index on vehicles for vehicle_owner
        Schema::table('vehicle', function (Blueprint $table) {
            $table->index('vehicle_owner', 'idx_vehicle_owner');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop index on vehicle for vehicle_owner
        Schema::table('vehicle', function (Blueprint $table) {
            $table->dropIndex('idx_vehicle_owner');
        });

        // Drop index on rent_payments for status
        Schema::table('rent_payments', function (Blueprint $table) {
            $table->dropIndex('idx_rent_payments_status');
        });

        // Drop index on rent_payments for due_date
        Schema::table('rent_payments', function (Blueprint $table) {
            $table->dropIndex('idx_rent_payments_due_date');
        });

        // Drop index on leasingcontracts for start_date and end_date
        Schema::table('leasingcontracts', function (Blueprint $table) {
            $table->dropIndex('idx_leasing_contracts_dates');
        });
    }
};
