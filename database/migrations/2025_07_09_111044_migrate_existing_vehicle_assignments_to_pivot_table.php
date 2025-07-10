<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Migrate existing vehicle assignments to the pivot table
        $contracts = DB::table('leasingcontracts')
            ->whereNotNull('vehicle_id')
            ->get(['id', 'vehicle_id', 'created_at', 'updated_at']);

        foreach ($contracts as $contract) {
            // Check if this relationship doesn't already exist in the pivot table
            $exists = DB::table('leasing_contract_vehicle')
                ->where('leasing_contract_id', $contract->id)
                ->where('vehicle_id', $contract->vehicle_id)
                ->exists();

            if (!$exists) {
                DB::table('leasing_contract_vehicle')->insert([
                    'leasing_contract_id' => $contract->id,
                    'vehicle_id' => $contract->vehicle_id,
                    'created_at' => $contract->created_at,
                    'updated_at' => $contract->updated_at,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove all pivot table entries that were migrated
        DB::table('leasing_contract_vehicle')->truncate();
    }
};
