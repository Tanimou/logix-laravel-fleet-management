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
            // Drop the foreign key constraint first
            $table->dropForeign(['vehicle_id']);
            // Drop and recreate the column as nullable
            $table->dropColumn('vehicle_id');
        });
        
        Schema::table('leasingcontracts', function (Blueprint $table) {
            // Add it back as nullable
            $table->char('vehicle_id', 26)->nullable()->after('title');
            $table->foreign('vehicle_id')->references('id')->on('vehicle');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leasingcontracts', function (Blueprint $table) {
            // Drop the foreign key constraint first
            $table->dropForeign(['vehicle_id']);
            $table->dropColumn('vehicle_id');
        });
        
        Schema::table('leasingcontracts', function (Blueprint $table) {
            // Add it back as NOT NULL
            $table->char('vehicle_id', 26)->nullable(false)->after('title');
            $table->foreign('vehicle_id')->references('id')->on('vehicle');
        });
    }
};
