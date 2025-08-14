<?php

namespace App\Console\Commands;

use App\Enums\LocationTypeEnum;
use App\Enums\VehicleCategoryEnum;
use App\Models\CompanyAccount;
use App\Models\ContractOption;
use App\Models\LeasingContract;
use App\Models\Vehicle;
use App\Models\VehicleOwner;
use Carbon\Carbon;
use Faker\Factory as Faker;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PopulateLeasingContractsCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'populate:leasing-contracts 
                            {company_account_id : The company account ID}
                            {count : Number of leasing contracts to create}
                            {--dry-run : Show what would be created without actually creating}';

    /**
     * The console command description.
     */
    protected $description = 'Create FIXED leasing contracts for TRUCK category vehicles only with realistic data in XOF currency';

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

    // Show company display name (fallback to N/A)
    $this->info("🏢 Company: " . ($company->company->name ?? 'N/A'));
        $this->info("🚛 Creating {$count} FIXED leasing contracts for TRUCK vehicles...");

        // Get available TRUCK vehicles with owners
        $availableTrucks = $this->getAvailableTruckVehicles($companyAccountId);
        
        if ($availableTrucks->isEmpty()) {
            $this->error("❌ No TRUCK vehicles with owners found or all trucks already have leasing contracts");
            $this->info("💡 Create some TRUCK vehicles first using: php artisan populate:vehicles {$companyAccountId} truck {count}");
            $this->info("💡 And assign owners using: php artisan populate:vehicle-owners {$companyAccountId} {count}");
            return Command::FAILURE;
        }

        $this->info("✅ Found {$availableTrucks->count()} available TRUCK vehicles with owners");

        if ($dryRun) {
            $this->warn("🔍 DRY RUN MODE - No data will be created");
            $this->performDryRun($availableTrucks, $count);
            return Command::SUCCESS;
        }

        if (!$this->confirm("Do you want to proceed with creating {$count} leasing contracts?")) {
            $this->info('❌ Operation cancelled by user.');
            return Command::SUCCESS;
        }

        // Validate that the required ContractOption exists
        $contractOption = ContractOption::where('name', 'Loyer Fixe Mensuel')->first();
        if (!$contractOption) {
            $this->error("❌ ContractOption 'Loyer Fixe Mensuel' not found in database");
            $this->info("💡 Please ensure ContractOptions are seeded properly");
            return Command::FAILURE;
        }

        try {
            $createdContracts = $this->createLeasingContracts($availableTrucks, $count, $companyAccountId);
            $this->displayResults($createdContracts);
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("❌ Error creating leasing contracts: " . $e->getMessage());
            return Command::FAILURE;
        }
    }

    /**
     * Get available TRUCK vehicles with vehicle owners (not assigned to any leasing contract)
     */
    private function getAvailableTruckVehicles(string $companyAccountId): \Illuminate\Database\Eloquent\Collection
    {
        // Get truck vehicles that don't have a leasing_contract_id assigned and have owners
        return Vehicle::where('company_account_id', $companyAccountId)
            ->where('vehicle_category', VehicleCategoryEnum::TRUCK)
            ->where('is_active', true)
            ->whereNull('leasing_contract_id') // Not assigned to any leasing contract
            ->whereNotNull('vehicle_owner') // Must have an owner (correct column name)
            ->with(['vehicleBrand', 'vehicleModel', 'vehicleOwner'])
            ->get();
    }

    /**
     * Perform dry run to show what would be created
     */
    private function performDryRun(\Illuminate\Database\Eloquent\Collection $availableTrucks, int $count): void
    {
        $this->info("\n🔍 Sample leasing contracts that would be created:");
        
        // Clone the collection for dry run simulation
        $truckPool = $availableTrucks->shuffle();
        
        for ($i = 1; $i <= min($count, 3); $i++) {
            if ($truckPool->isEmpty()) {
                $this->info("\n⚠️  No more trucks available for Contract #{$i}");
                break;
            }
            
            // Take one truck from pool (simulate actual assignment)
            $selectedTruck = $truckPool->shift();
            $contractData = $this->generateLeasingContractData($selectedTruck);
            
            $this->line("\n🚛 Leasing Contract #{$i}:");
            $this->line("   📝 Title: {$contractData['title']}");
            $this->line("   📅 Period: {$contractData['start_date']} → {$contractData['end_date']} ({$contractData['duration_years']} years)");
            $this->line("   💰 Fixed Rent: {$contractData['fixed_rent_amount']} FCFA/month");
            $this->line("   🏭 Location Type: {$contractData['location_type']->value}");
            $this->line("   📋 Periodicity: {$contractData['periodicity']}");
            $this->line("   🚛 Vehicle: {$selectedTruck->plate_number} ({$selectedTruck->vehicleBrand->name} {$selectedTruck->vehicleModel->name})");
            $this->line("   👤 Owner: {$selectedTruck->vehicleOwner->owner_name}");
        }

        if ($count > 3) {
            $remainingTrucks = $truckPool->count();
            $this->info("\n... and " . ($count - 3) . " more contracts would be created");
            $this->info("Remaining trucks available: {$remainingTrucks}");
        }
    }

    /**
     * Create leasing contracts
     */
    private function createLeasingContracts(\Illuminate\Database\Eloquent\Collection $availableTrucks, int $count, string $companyAccountId): array
    {
        $createdContracts = [];
        $progressBar = $this->output->createProgressBar($count);
        $progressBar->setFormat(' %current%/%max% [%bar%] %percent:3s%% %message%');
        
        $this->info("🏭 Creating {$count} leasing contracts...");
        $progressBar->start();

        DB::beginTransaction();
        
        try {
            $truckPool = $availableTrucks->shuffle();
            
            for ($i = 1; $i <= $count; $i++) {
                $progressBar->setMessage("Creating leasing contract #{$i}...");
                
                if ($truckPool->isEmpty()) {
                    $this->newLine();
                    $this->warn("⚠️  Ran out of available TRUCK vehicles with owners. Created " . ($i - 1) . " contracts.");
                    break;
                }
                
                // Take one truck from pool
                $selectedTruck = $truckPool->shift();
                
                // Generate contract data
                $contractData = $this->generateLeasingContractData($selectedTruck);
                
                // Get company ID from company account (use full UUID)
                $companyAccount = CompanyAccount::find($companyAccountId);
                $contractData['company_id'] = $companyAccount->company->id;
                
                // Create leasing contract
                $contract = LeasingContract::create($contractData);
                
                // Update vehicle to assign it to this leasing contract
                $selectedTruck->update(['leasing_contract_id' => $contract->id]);
                
                $contract->assignedVehicle = $selectedTruck;
                $createdContracts[] = $contract;
                $progressBar->advance();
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
     * Generate realistic leasing contract data for FIXED location type
     */
    private function generateLeasingContractData(Vehicle $vehicle): array
    {
        // Generate realistic dates ensuring 2-3 years duration from current year
        $currentYear = 2025; // Current year from context
        
        // Use Carbon to generate start date (between now and +6 months)
        $startDate = Carbon::now()->addDays(rand(0, 180)); // 0 to 180 days from now (6 months)
        
        // Contract duration: 2 or 3 years
        $durationYears = $this->faker->randomElement([2, 3]);
        $endDate = $startDate->copy()->addYears($durationYears);
        
        // Generate realistic fixed rent amounts in XOF (FCFA) for trucks
        $fixedRentAmount = $this->faker->numberBetween(500000, 1200000); // 500k-1.2M FCFA per month for trucks

        // Generate realistic full contract titles for trucks
        $contractTypes = [
            'Contrat de Location avec Option d\'Achat - Poids Lourd',
            'Contrat de Leasing Opérationnel - Transport de Marchandises',
            'Location Longue Durée - Véhicule Utilitaire',
            'Contrat de Location Financière - Camion de Transport',
            'Convention de Leasing - Véhicule Industriel',
            'Contrat Location avec Maintenance - Poids Lourd',
        ];
        
        // Create full title with vehicle info and unique identifier
        $baseTitle = $this->faker->randomElement($contractTypes);
        $vehicleInfo = "{$vehicle->plate_number}";
        $uniqueId = strtoupper(Str::random(6));
        $title = "{$baseTitle} - {$vehicleInfo} - Ref: {$uniqueId}";
        
        // Realistic periodicities (shorter for database constraint)
        $periodicities = ['daily', 'monthly', 'annualy'];
        
        // Get the ContractOption ID for "Loyer Fixe Mensuel"
        $contractOption = ContractOption::where('name', 'Loyer Fixe Mensuel')->first();
        if (!$contractOption) {
            throw new \Exception("ContractOption 'Loyer Fixe Mensuel' not found");
        }

        return [
            'title' => $title,
            'vehicle_owner_id' => $vehicle->vehicle_owner, // Use correct column name
            'start_date' => $startDate->format('Y-m-d'), // Date only, no timestamp
            'end_date' => $endDate->format('Y-m-d'), // Date only, no timestamp
            'periodicity' => $this->faker->randomElement($periodicities),
            'location_type' => LocationTypeEnum::FIXED,
            'contract_option' => $contractOption->id, // Use the actual ContractOption ID
            'fixed_rent_amount' => $fixedRentAmount,
            'duration_years' => $durationYears, // For display only
        ];
    }

    /**
     * Display creation results
     */
    private function displayResults(array $createdContracts): void
    {
        $this->newLine();
        $this->info("🎉 Successfully created " . count($createdContracts) . " leasing contracts!");
        
        // Summary by periodicity
        $periodicitySummary = collect($createdContracts)->groupBy('periodicity');
        $this->info("📊 Periodicity Summary:");
        foreach ($periodicitySummary as $periodicity => $contracts) {
            $periodicityIcon = match($periodicity) {
                'mensuel' => '📅',
                'trimestriel' => '📊',
                'semestriel' => '📋',
                default => '📄'
            };
            $this->line("   {$periodicityIcon} {$periodicity}: " . count($contracts) . " contracts");
        }

        // Show sample contracts
        $this->info("\n📋 Sample Created Leasing Contracts:");
        foreach (collect($createdContracts)->take(3) as $contract) {
            $vehicle = $contract->assignedVehicle ?? null;
            $vehicleInfo = $vehicle ? "{$vehicle->plate_number} ({$vehicle->vehicleBrand->name} {$vehicle->vehicleModel->name})" : 'N/A';
            
            $this->line("   📝 {$contract->title}");
            // Ensure date-only display regardless of DB driver formatting
            $start = $contract->start_date ? Carbon::parse($contract->start_date)->format('Y-m-d') : 'N/A';
            $end = $contract->end_date ? Carbon::parse($contract->end_date)->format('Y-m-d') : 'N/A';
            $this->line("      📅 {$start} → {$end}");
            $this->line("      💰 {$contract->fixed_rent_amount} FCFA/month");
            $this->line("      🏭 {$contract->location_type->value} | 📋 {$contract->periodicity}");
            $this->line("      🚛 {$vehicleInfo}");
        }

        if (count($createdContracts) > 3) {
            $this->info("... and " . (count($createdContracts) - 3) . " more contracts");
        }

        $this->newLine();
        $this->info("✅ All contracts use FIXED location type with realistic FCFA amounts!");
    }
}
