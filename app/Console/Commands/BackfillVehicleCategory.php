<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Vehicle;
use App\Enums\VehicleCategoryEnum;
use Illuminate\Support\Facades\DB;

class BackfillVehicleCategory extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'vehicle:backfill-category {--dry-run : Show what would be updated without making changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Backfill vehicle_category field for existing vehicles with VTC category';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting vehicle category backfill...');
        
        $isDryRun = $this->option('dry-run');
        
        if ($isDryRun) {
            $this->warn('DRY RUN MODE - No changes will be made');
        }

        // Find vehicles without vehicle_category or with null vehicle_category
        $vehicles = Vehicle::whereNull('vehicle_category')
            ->orWhere('vehicle_category', '')
            ->get();

        $count = $vehicles->count();
        
        if ($count === 0) {
            $this->info('No vehicles found that need category backfill.');
            return 0;
        }

        $this->info("Found {$count} vehicles that need category backfill.");

        if (!$isDryRun) {
            $this->info('Updating vehicles...');
            
            $updatedCount = Vehicle::whereNull('vehicle_category')
                ->orWhere('vehicle_category', '')
                ->update(['vehicle_category' => VehicleCategoryEnum::VTC->value]);
            
            $this->info("Successfully updated {$updatedCount} vehicles with VTC category.");
        } else {
            $this->table(
                ['ID', 'Plate Number', 'Company Account ID', 'Current Category'],
                $vehicles->map(function ($vehicle) {
                    return [
                        $vehicle->id,
                        $vehicle->plate_number ?: $vehicle->temporary_plate_number ?: 'N/A',
                        $vehicle->company_account_id,
                        $vehicle->vehicle_category ?: 'NULL'
                    ];
                })->toArray()
            );
            
            $this->warn("DRY RUN: Would update {$count} vehicles with VTC category");
            $this->info('Run without --dry-run to perform the actual update');
        }

        return 0;
    }
}
