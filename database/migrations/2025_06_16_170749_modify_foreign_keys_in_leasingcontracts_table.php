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
        Schema::table('leasingcontracts', function (Blueprint $table) {
            // Drop foreign key constraints first
            $table->dropForeign(['vehicle_id']);
            $table->dropForeign(['vehicle_owner_id']);
            $table->dropForeign(['company_id']);

            // Change column types
            $table->string('vehicle_id', 36)->change();
            $table->string('vehicle_owner_id', 36)->change();
            $table->string('company_id', 36)->change();

            // Re-add foreign key constraints
            $table->foreign('vehicle_id')->references('id')->on('vehicle');
            $table->foreign('vehicle_owner_id')->references('id')->on('vehicleowner');
            $table->foreign('company_id')->references('id')->on('company');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leasingcontracts', function (Blueprint $table) {
            // It's complex to revert these changes, as we don't know the original state.
            // For this case, we'll just drop and re-add with the old (incorrect) type
            // This is a simplification and might not work in all scenarios.
            $table->dropForeign(['vehicle_id']);
            $table->dropForeign(['vehicle_owner_id']);
            $table->dropForeign(['company_id']);

            $table->uuid('vehicle_id')->change();
            $table->uuid('vehicle_owner_id')->change();
            $table->uuid('company_id')->change();

            $table->foreign('vehicle_id')->references('id')->on('vehicle');
            $table->foreign('vehicle_owner_id')->references('id')->on('vehicleowner');
            $table->foreign('company_id')->references('id')->on('company');
        });
    }
};
