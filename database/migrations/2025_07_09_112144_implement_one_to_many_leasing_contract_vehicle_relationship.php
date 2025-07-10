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
        // 1. Drop the pivot table since we're going back to one-to-many
        Schema::dropIfExists('leasing_contract_vehicle');
        
        // 2. Add leasing_contract_id to vehicle table for one-to-many relationship
        Schema::table('vehicle', function (Blueprint $table) {
            $table->foreignId('leasing_contract_id')->nullable()->constrained('leasingcontracts')->onDelete('set null');
            $table->index('leasing_contract_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove the foreign key from vehicle table
        Schema::table('vehicle', function (Blueprint $table) {
            $table->dropForeign(['leasing_contract_id']);
            $table->dropColumn('leasing_contract_id');
        });
        
        // Recreate the pivot table if needed for rollback
        Schema::create('leasing_contract_vehicle', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leasing_contract_id')->constrained('leasingcontracts')->onDelete('cascade');
            $table->foreignUlid('vehicle_id')->constrained('vehicle')->onDelete('cascade');
            $table->timestamps();
            $table->unique(['leasing_contract_id', 'vehicle_id']);
        });
    }
};
