<?php

namespace App\Console\Commands;

use App\Enums\VehicleCategoryEnum;
use App\Models\CompanyAccount;
use App\Models\Fleet;
use App\Models\Vehicle;
use App\Models\VehicleContract;
use Carbon\Carbon;
use Faker\Factory as Faker;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PopulateVehicleContractsCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'populate:vehicle-contracts 
                            {company_account_id : The company account ID}
                            {count : Number of vehicle contracts to create}
                            {--dry-run : Show what would be created without actually creating}';

    /**
     * The console command description.
     */
    protected $description = 'Create vehicle contracts for VTC category vehicles only with consistent and coherent data';

    private $faker;

    public function __construct()
    {
        parent::__construct();
        $this->faker = Faker::create('fr_FR'); // French faker for realistic data
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $companyAccountId = $this->argument('company_account_id');
        $count = (int) $this->argument('count');
        $dryRun = $this->option('dry-run');

        if ($count <= 0) {
            $this->error('❌ Count must be greater than 0');
            return Command::FAILURE;
        }

        // Validate company exists
        $company = CompanyAccount::find($companyAccountId);
        if (!$company) {
            $this->error("❌ Company with ID {$companyAccountId} not found");
            return Command::FAILURE;
        }

        $this->info("🏢 Company: {$company->company_name}");
        $this->info("📋 Creating {$count} vehicle contracts for VTC vehicles...");

        // Get available VTC vehicles
        $availableVtcVehicles = $this->getAvailableVtcVehicles($companyAccountId);
        
        if ($availableVtcVehicles->isEmpty()) {
            $this->error("❌ No VTC vehicles found or all VTC vehicles already have active contracts");
        $this->info("💡 Create some VTC vehicles first using: php artisan vehicles:populate {$companyAccountId} vtc {count}");
            return Command::FAILURE;
        }

        $this->info("✅ Found {$availableVtcVehicles->count()} available VTC vehicles");

        if ($dryRun) {
            $this->warn("🔍 DRY RUN MODE - No data will be created");
            $this->performDryRun($availableVtcVehicles, $count);
            return Command::SUCCESS;
        }

        if (!$this->confirm("Do you want to proceed with creating {$count} vehicle contracts?")) {
            $this->info('❌ Operation cancelled by user.');
            return Command::SUCCESS;
        }

        try {
            $createdContracts = $this->createContracts($availableVtcVehicles, $count, $companyAccountId);
            $this->displayResults($createdContracts);
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("❌ Error creating contracts: " . $e->getMessage());
            return Command::FAILURE;
        }
    }

    /**
     * Get available VTC vehicles (not assigned to any active contract)
     */
    private function getAvailableVtcVehicles(string $companyAccountId): \Illuminate\Database\Eloquent\Collection
    {
        // Get all VTC vehicles for the company
        $allVtcVehicles = Vehicle::where('company_account_id', $companyAccountId)
            ->where('vehicle_category', VehicleCategoryEnum::VTC)
            ->where('is_active', true)
            ->get();

        // Get vehicle IDs that are already in active contracts
        $activeContractIds = VehicleContract::where('status', 'active')
            ->pluck('id');

        $assignedVehicleIds = Fleet::whereIn('vehicle_contract_id', $activeContractIds)
            ->get()
            ->pluck('vehicle_ids')
            ->flatten()
            ->unique();

        // Filter out vehicles that are already assigned to active contracts
        return $allVtcVehicles->reject(function ($vehicle) use ($assignedVehicleIds) {
            return $assignedVehicleIds->contains($vehicle->id);
        });
    }

    /**
     * Perform dry run to show what would be created
     */
    private function performDryRun(\Illuminate\Database\Eloquent\Collection $availableVehicles, int $count): void
    {
        $this->info("\n🔍 Sample contracts that would be created:");
        
        // Clone the collection for dry run simulation
        $vehiclePool = $availableVehicles->shuffle();
        
        for ($i = 1; $i <= min($count, 3); $i++) {
            $contractData = $this->generateContractData();
            $vehicleCount = min(rand(2, 5), $vehiclePool->count());
            
            if ($vehicleCount === 0) {
                $this->info("\n⚠️  No more vehicles available for Contract #{$i}");
                break;
            }
            
            // Take vehicles from pool (simulate actual assignment)
            $selectedVehicles = $vehiclePool->splice(0, $vehicleCount);
            
            $this->line("\n📋 Contract #{$i}:");
            $this->line("   📝 Title: {$contractData['title']}");
            $this->line("   📅 Period: {$contractData['contract_start_date']->format('d/m/Y')} → {$contractData['contract_end_date']->format('d/m/Y')}");
            $this->line("   💰 Amount: {$contractData['minimum_amount']} - {$contractData['maximum_amount']} FCFA");
            $this->line("   ⚡ Status: {$contractData['status']}");
            $this->line("   🚗 Vehicles: {$vehicleCount} VTC vehicles");
            
            foreach ($selectedVehicles as $vehicle) {
                $this->line("      • {$vehicle->plate_number} ({$vehicle->vehicleBrand->name} {$vehicle->vehicleModel->name})");
            }
        }

        if ($count > 3) {
            $remainingVehicles = $vehiclePool->count();
            $this->info("\n... and " . ($count - 3) . " more contracts would be created");
            $this->info("Remaining vehicles available: {$remainingVehicles}");
        }
    }

    /**
     * Create vehicle contracts and fleets
     */
    private function createContracts(\Illuminate\Database\Eloquent\Collection $availableVehicles, int $count, string $companyAccountId): array
    {
        $createdContracts = [];
        $progressBar = $this->output->createProgressBar($count);
        $progressBar->setFormat(' %current%/%max% [%bar%] %percent:3s%% %message%');
        
        $this->info("🏭 Creating {$count} contracts...");
        $progressBar->start();

        DB::beginTransaction();
        
        try {
            $availableVehiclesPool = $availableVehicles->shuffle();
            
            for ($i = 1; $i <= $count; $i++) {
                $progressBar->setMessage("Creating contract #{$i}...");
                
                // Generate contract data
                $contractData = $this->generateContractData();
                $contract = VehicleContract::create($contractData);
                
                // Assign vehicles to this contract (2-5 vehicles per contract)
                $vehicleCount = min(rand(2, 5), $availableVehiclesPool->count());
                if ($vehicleCount > 0) {
                    $contractVehicles = $availableVehiclesPool->splice(0, $vehicleCount);
                    
                    // Create fleet record
                    Fleet::create([
                        'company_account_id' => $companyAccountId,
                        'vehicle_contract_id' => $contract->id,
                        'vehicle_ids' => $contractVehicles->pluck('id')->toArray(),
                    ]);
                    
                    $contract->assignedVehicles = $contractVehicles;
                }
                
                $createdContracts[] = $contract;
                $progressBar->advance();
                
                // Stop if we run out of available vehicles
                if ($availableVehiclesPool->isEmpty()) {
                    $this->newLine();
                    $this->warn("⚠️  Ran out of available VTC vehicles. Created {$i} contracts.");
                    break;
                }
            }
            
            DB::commit();
            $progressBar->finish();
            $this->newLine();
            
        } catch (\Exception $e) {
            DB::rollBack();
            $progressBar->finish();
            $this->newLine();
            throw $e;
        }

        return $createdContracts;
    }

    /**
     * Generate consistent and coherent contract data
     */
    private function generateContractData(): array
    {
        // Generate realistic dates ensuring logical consistency
        $startDate = $this->faker->dateTimeBetween('-6 months', '+2 months');
        $endDate = $this->faker->dateTimeBetween($startDate, '+2 years');
        
        // Determine status based on dates
        $now = Carbon::now();
        $startCarbon = Carbon::instance($startDate);
        $endCarbon = Carbon::instance($endDate);
        
        if ($now->lt($startCarbon)) {
            $status = 'pending'; // Contract hasn't started yet
        } elseif ($now->gt($endCarbon)) {
            $status = 'expired'; // Contract has ended
        } else {
            $status = 'active'; // Contract is currently active
        }

        // Generate realistic contract amounts in XOF (FCFA)
        $minAmount = $this->faker->numberBetween(9000000, 18000000); // 9M-18M FCFA minimum
        $maxAmount = $minAmount + $this->faker->numberBetween(6000000, 30000000); // Additional 6M-30M FCFA

        // Generate realistic contract titles
        $contractTypes = [
            'Contrat de Location VTC Premium',
            'Convention de Mise à Disposition Véhicules',
            'Accord de Leasing Longue Durée VTC',
            'Contrat de Location Opérationnelle',
            'Convention de Service Transport Privé',
            'Contrat LLD Véhicules de Tourisme',
        ];

        return [
            'title' => $this->faker->randomElement($contractTypes) . ' - ' . strtoupper(Str::random(6)),
            'contract_start_date' => $startCarbon,
            'contract_end_date' => $endCarbon,
            'minimum_amount' => $minAmount,
            'maximum_amount' => $maxAmount,
            'status' => $status,
        ];
    }

    /**
     * Display creation results
     */
    private function displayResults(array $createdContracts): void
    {
        $this->newLine();
        $this->info("🎉 Successfully created " . count($createdContracts) . " vehicle contracts!");
        
        // Summary by status
        $statusSummary = collect($createdContracts)->groupBy('status');
        $this->info("📊 Status Summary:");
        foreach ($statusSummary as $status => $contracts) {
            $statusIcon = match($status) {
                'active' => '✅',
                'pending' => '⏳',
                'expired' => '❌',
                default => '📋'
            };
            $this->line("   {$statusIcon} {$status}: " . count($contracts) . " contracts");
        }

        // Show sample contracts
        $this->info("\n📋 Sample Created Contracts:");
        foreach (collect($createdContracts)->take(3) as $contract) {
            $vehicleCount = isset($contract->assignedVehicles) ? $contract->assignedVehicles->count() : 0;
            $this->line("   📝 {$contract->title}");
            $this->line("      📅 {$contract->contract_start_date->format('d/m/Y')} → {$contract->contract_end_date->format('d/m/Y')}");
            $this->line("      💰 {$contract->minimum_amount} - {$contract->maximum_amount} FCFA");
            $this->line("      ⚡ {$contract->status} | 🚗 {$vehicleCount} vehicles");
        }

        if (count($createdContracts) > 3) {
            $this->info("... and " . (count($createdContracts) - 3) . " more contracts");
        }

        $this->newLine();
        $this->info("✅ All contracts have consistent dates and logical status values!");
    }
}
