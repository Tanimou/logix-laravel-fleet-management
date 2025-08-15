<?php

namespace App\Console\Commands;

use App\Models\Garage;
use App\Models\VehicleMaintenance;
use App\Models\Vehicle;
use App\Models\CompanyAccount;
use App\Models\MaintenanceOperations;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Faker\Factory as Faker;
use Carbon\Carbon;

class PopulateVehicleMaintenanceCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'populate:vehicle-maintenance 
                            {--company_account_id= : The company account ID (required)}
                            {--dry-run : Show what would be created without actually creating}';

    /**
     * The console description of the command.
     *
     * @var string
     */
    protected $description = 'Populate Vehicle Maintenance data with realistic Ivory Coast garages, maintenance, and reparation records';

    private $faker;
    private $companyAccountId;
    private $garages = [];
    private $vehicles = [];
    private $maintenanceOperations = [];

    public function __construct()
    {
        parent::__construct();
        $this->faker = Faker::create('fr_FR');
    }

    public function handle()
    {
        $this->info('🔧 Vehicle Maintenance & Garage Population System');
        $this->info('==================================================');

        // Get company account ID
        $this->companyAccountId = $this->option('company_account_id');
        if (!$this->companyAccountId) {
            $this->companyAccountId = $this->ask('Enter Company Account ID');
        }

        // Validate company exists
        if (!$this->validateCompany()) {
            return Command::FAILURE;
        }

        // Load existing data
        $this->loadExistingData();

        $isDryRun = $this->option('dry-run');
        
        if ($isDryRun) {
            $this->info('🔍 DRY RUN MODE - No data will be created');
        }

        // Step 1: Garage creation
        $this->handleGarageCreation($isDryRun);

        // Step 2: Maintenance creation
        $this->handleMaintenanceCreation($isDryRun);

        // Step 3: Reparation creation
        $this->handleReparationCreation($isDryRun);

        $this->displayFinalSummary();
        return Command::SUCCESS;
    }

    private function validateCompany(): bool
    {
        $company = CompanyAccount::find($this->companyAccountId);
        if (!$company) {
            $this->error("❌ Company with ID {$this->companyAccountId} not found");
            return false;
        }

        $this->info("✅ Company found: {$company->account_number}");
        return true;
    }

    private function loadExistingData(): void
    {
        $this->info('🔍 Loading existing data...');
        
        // Load vehicles for this company
        $this->vehicles = Vehicle::where('company_account_id', $this->companyAccountId)->get();
        $this->info("📊 Found {$this->vehicles->count()} vehicles for this company");

        // Load maintenance operations
        $this->maintenanceOperations = MaintenanceOperations::all();
        $this->info("📊 Found {$this->maintenanceOperations->count()} maintenance operations");

        // Load existing garages for this company
        $existingGarages = Garage::where('company_account_id', $this->companyAccountId)->count();
        $this->info("📊 Found {$existingGarages} existing garages for this company");
    }

    private function handleGarageCreation(bool $isDryRun): void
    {
        $this->info('');
        $this->info('🏭 GARAGE CREATION PHASE');
        $this->info('========================');

        $garageCount = (int) $this->ask('How many garages would you like to create for this company?', '5');
        
        if ($garageCount <= 0) {
            $this->info('⏭️ Skipping garage creation...');
            return;
        }

        if ($isDryRun) {
            $this->performGarageDryRun($garageCount);
        } else {
            $this->createGarages($garageCount);
        }
    }

    private function handleMaintenanceCreation(bool $isDryRun): void
    {
        $this->info('');
        $this->info('🔧 MAINTENANCE CREATION PHASE');
        $this->info('==============================');

        // Load garages (existing + newly created)
        $this->garages = Garage::where('company_account_id', $this->companyAccountId)->get();
        
        if ($this->garages->isEmpty()) {
            $this->warn('⚠️ No garages found. Cannot create maintenance records.');
            return;
        }

        $maintenanceCount = (int) $this->ask('How many maintenance records would you like to create?', '20');
        
        if ($maintenanceCount <= 0) {
            $this->info('⏭️ Skipping maintenance creation...');
            return;
        }

        if ($isDryRun) {
            $this->performMaintenanceDryRun($maintenanceCount);
        } else {
            $this->createMaintenanceRecords($maintenanceCount);
        }
    }

    private function handleReparationCreation(bool $isDryRun): void
    {
        $this->info('');
        $this->info('🔨 REPARATION CREATION PHASE');
        $this->info('=============================');

        if ($this->garages->isEmpty()) {
            $this->warn('⚠️ No garages found. Cannot create reparation records.');
            return;
        }

        $reparationCount = (int) $this->ask('How many reparation records would you like to create?', '15');
        
        if ($reparationCount <= 0) {
            $this->info('⏭️ Skipping reparation creation...');
            return;
        }

        if ($isDryRun) {
            $this->performReparationDryRun($reparationCount);
        } else {
            $this->createReparationRecords($reparationCount);
        }
    }

    private function performGarageDryRun(int $count): void
    {
        $this->info("🔍 DRY RUN: Would create {$count} garages");
        $this->info('');

        for ($i = 1; $i <= min($count, 3); $i++) {
            $garageData = $this->generateGarageData();
            $this->info("🏭 Garage #{$i}:");
            $this->info("   📍 Name: {$garageData['name']}");
            $this->info("   👤 Manager: {$garageData['garage_manager']}");
            $this->info("   📞 Phone: {$garageData['garage_manager_phone_number']}");
            $this->info("   🌍 Location: {$garageData['garage_location']}");
            $this->info("   📊 Coordinates: {$garageData['lat']}, {$garageData['long']}");
            $this->info('');
        }

        if ($count > 3) {
            $this->info("... and " . ($count - 3) . " more garages");
        }
    }

    private function createGarages(int $count): void
    {
        $this->info("🏭 Creating {$count} garages...");
        
        $progressBar = $this->output->createProgressBar($count);
        $progressBar->start();

        $created = 0;
        for ($i = 1; $i <= $count; $i++) {
            try {
                $garageData = $this->generateGarageData();
                Garage::create($garageData);
                $created++;
                $progressBar->advance();
            } catch (\Exception $e) {
                $this->error("❌ Error creating garage #{$i}: " . $e->getMessage());
                Log::error("Error creating garage: " . $e->getMessage());
            }
        }

        $progressBar->finish();
        $this->info('');
        $this->info("✅ Successfully created {$created} garages");
    }

    private function performMaintenanceDryRun(int $count): void
    {
        $this->info("🔍 DRY RUN: Would create {$count} maintenance records");
        $this->info('');

        for ($i = 1; $i <= min($count, 3); $i++) {
            $maintenanceData = $this->generateMaintenanceData();
            $vehicle = $this->vehicles->find($maintenanceData['vehicle_id']);
            $garage = $this->garages->find($maintenanceData['maintenance_garage']);
            $operation = $this->maintenanceOperations->find($maintenanceData['motif']);

            $this->info("🔧 Maintenance #{$i}:");
            $this->info("   🚗 Vehicle: {$vehicle->plate_number}");
            $this->info("   🏭 Garage: {$garage->name}");
            $this->info("   🛠️ Operation: {$operation->name}");
            $this->info("   📅 Dates: {$maintenanceData['maintenance_start_date_probable']} → {$maintenanceData['maintenance_end_date_probable']}");
            $this->info("   💰 Cost: {$maintenanceData['maintenance_cost']} XOF");
            $this->info("   📋 Status: {$maintenanceData['status']}");
            $this->info('');
        }

        if ($count > 3) {
            $this->info("... and " . ($count - 3) . " more maintenance records");
        }
    }

    private function createMaintenanceRecords(int $count): void
    {
        $this->info("🔧 Creating {$count} maintenance records...");
        
        $progressBar = $this->output->createProgressBar($count);
        $progressBar->start();

        $created = 0;
        for ($i = 1; $i <= $count; $i++) {
            try {
                $maintenanceData = $this->generateMaintenanceData();
                VehicleMaintenance::create($maintenanceData);
                $created++;
                $progressBar->advance();
            } catch (\Exception $e) {
                $this->error("❌ Error creating maintenance #{$i}: " . $e->getMessage());
                Log::error("Error creating maintenance: " . $e->getMessage());
            }
        }

        $progressBar->finish();
        $this->info('');
        $this->info("✅ Successfully created {$created} maintenance records");
    }

    private function performReparationDryRun(int $count): void
    {
        $this->info("🔍 DRY RUN: Would create {$count} reparation records");
        $this->info('');

        for ($i = 1; $i <= min($count, 3); $i++) {
            $reparationData = $this->generateReparationData();
            $vehicle = $this->vehicles->find($reparationData['vehicle_id']);
            $garage = $this->garages->find($reparationData['maintenance_garage']);

            $this->info("🔨 Reparation #{$i}:");
            $this->info("   🚗 Vehicle: {$vehicle->plate_number}");
            $this->info("   🏭 Garage: {$garage->name}");
            $this->info("   🔧 Motif: {$reparationData['motif']}");
            $this->info("   📅 Dates: {$reparationData['maintenance_start_date']} → {$reparationData['maintenance_end_date']}");
            $this->info("   💰 Cost: {$reparationData['maintenance_cost']} XOF");
            $this->info("   📋 Status: {$reparationData['status']}");
            $this->info('');
        }

        if ($count > 3) {
            $this->info("... and " . ($count - 3) . " more reparation records");
        }
    }

    private function createReparationRecords(int $count): void
    {
        $this->info("🔨 Creating {$count} reparation records...");
        
        $progressBar = $this->output->createProgressBar($count);
        $progressBar->start();

        $created = 0;
        for ($i = 1; $i <= $count; $i++) {
            try {
                $reparationData = $this->generateReparationData();
                VehicleMaintenance::create($reparationData);
                $created++;
                $progressBar->advance();
            } catch (\Exception $e) {
                $this->error("❌ Error creating reparation #{$i}: " . $e->getMessage());
                Log::error("Error creating reparation: " . $e->getMessage());
            }
        }

        $progressBar->finish();
        $this->info('');
        $this->info("✅ Successfully created {$created} reparation records");
    }

    private function generateGarageData(): array
    {
        $garageNames = [
            'Garage Auto Plateau',
            'Garage Mécanique Moderne',
            'Garage de la Paix',
            'Garage Central Abidjan',
            'Garage Express Services',
            'Garage Technique Avancé',
            'Garage du Commerce',
            'Garage Professionnel Plus',
            'Garage Auto Solutions',
            'Garage Réparation Rapide'
        ];

        $ivorianCities = [
            'Abidjan', 'Bouaké', 'Daloa', 'Yamoussoukro', 'San-Pédro',
            'Korhogo', 'Man', 'Divo', 'Gagnoa', 'Abengourou'
        ];

        $cityAreas = [
            'Cocody', 'Plateau', 'Adjamé', 'Yopougon', 'Marcory',
            'Treichville', 'Koumassi', 'Port-Bouët', 'Abobo', 'Attécoubé'
        ];

        $city = $this->faker->randomElement($ivorianCities);
        $area = $this->faker->randomElement($cityAreas);
        
        // Ivory Coast coordinates (approximate bounds)
        $lat = $this->faker->randomFloat(6, 4.3, 10.5);  // Latitude range for Ivory Coast
        $long = $this->faker->randomFloat(6, -8.6, -2.5); // Longitude range for Ivory Coast

        return [
            'name' => $this->faker->randomElement($garageNames) . ' ' . $city,
            'description' => 'Garage spécialisé dans la maintenance et réparation automobile',
            'garage_manager' => $this->faker->firstName . ' ' . $this->faker->lastName,
            'garage_manager_phone_number' => $this->generateIvorianPhoneNumber(),
            'garage_location' => $city . ' - ' . $area,
            'lat' => $lat,
            'long' => $long,
            'company_account_id' => $this->companyAccountId,
            'is_active' => true,
            'created_by' => null,
        ];
    }

    private function generateMaintenanceData(): array
    {
        $vehicle = $this->vehicles->random();
        $garage = $this->garages->random();
        $operation = $this->maintenanceOperations->random();

        // Generate realistic maintenance dates
        $startDate = Carbon::now()->subDays(rand(1, 90));
        $endDate = (clone $startDate)->addDays(rand(1, 7));

        $statuses = ['En attente', 'En cours', 'Terminé'];
        $status = $this->faker->randomElement($statuses);

        // Realistic maintenance costs (in XOF)
        $costs = [
            'vidange' => rand(25000, 45000),
            'Remplacement' => rand(15000, 85000),
            'Inpection' => rand(5000, 25000),
            'Profondeur' => rand(10000, 30000),
            'Rotation' => rand(20000, 50000),
            'Plaquette' => rand(40000, 120000),
        ];

        $cost = $costs['Remplacement']; // Default
        foreach ($costs as $keyword => $costRange) {
            if (strpos($operation->name, $keyword) !== false) {
                $cost = $costRange;
                break;
            }
        }

        return [
            'vehicle_id' => $vehicle->id,
            'maintenance_type' => 'Maintenance',
            'maintenance_responsable' => $garage->garage_manager,
            'maintenance_garage' => $garage->id,
            'maintenance_start_date_probable' => $startDate->format('Y-m-d'),
            'maintenance_start_date' => $status !== 'En attente' ? $startDate->format('Y-m-d') : null,
            'maintenance_end_date_probable' => $endDate->format('Y-m-d'),
            'maintenance_end_date' => $status === 'Terminé' ? $endDate->format('Y-m-d') : null,
            'motif' => $operation->id,
            'description' => $this->generateMaintenanceDescription($operation->name),
            'maintenance_cost' => $cost,
            'status' => $status,
        ];
    }

    private function generateReparationData(): array
    {
        $vehicle = $this->vehicles->random();
        $garage = $this->garages->random();

        // Generate realistic reparation dates
        $startDate = Carbon::now()->subDays(rand(1, 60));
        $endDate = (clone $startDate)->addDays(rand(1, 14));

        $statuses = ['En attente', 'En cours', 'Terminé'];
        $status = $this->faker->randomElement($statuses);

        $reparationMotifs = [
            'Réparation moteur',
            'Réparation transmission',
            'Réparation carrosserie',
            'Réparation électrique',
            'Réparation climatisation',
            'Réparation freins',
            'Réparation suspension',
            'Réparation échappement',
            'Réparation radiateur',
            'Réparation pneu crevé'
        ];

        $motif = $this->faker->randomElement($reparationMotifs);
        
        // Reparation costs are generally higher than maintenance
        $cost = rand(50000, 350000);

        return [
            'vehicle_id' => $vehicle->id,
            'maintenance_type' => 'Reparation',
            'maintenance_responsable' => $garage->garage_manager,
            'maintenance_garage' => $garage->id,
            'maintenance_start_date' => $startDate->format('Y-m-d'),
            'maintenance_end_date' => $status === 'Terminé' ? $endDate->format('Y-m-d') : null,
            'motif' => $motif,
            'description' => $this->generateReparationDescription($motif),
            'maintenance_cost' => $cost,
            'status' => $status,
        ];
    }

    private function generateIvorianPhoneNumber(): string
    {
        $prefixes = ['01', '05', '07', '08', '09'];
        $prefix = $this->faker->randomElement($prefixes);
        $number = $prefix . $this->faker->numerify('########');
        
        return $number;
    }

    private function generateMaintenanceDescription(string $operationName): string
    {
        $descriptions = [
            "Maintenance préventive: {$operationName}",
            "Intervention programmée pour {$operationName}",
            "Contrôle et {$operationName} selon planning",
            "Maintenance périodique: {$operationName}",
            "Entretien véhicule: {$operationName}",
        ];

        return $this->faker->randomElement($descriptions);
    }

    private function generateReparationDescription(string $motif): string
    {
        $descriptions = [
            "Réparation urgente suite à panne: {$motif}",
            "Intervention corrective: {$motif}",
            "Dépannage et {$motif}",
            "Réparation après diagnostic: {$motif}",
            "Remise en état: {$motif}",
        ];

        return $this->faker->randomElement($descriptions);
    }

    private function displayFinalSummary(): void
    {
        $this->info('');
        $this->info('🎉 MAINTENANCE SYSTEM POPULATION COMPLETED!');
        $this->info('==========================================');
        
        // Count created records
        $garageCount = Garage::where('company_account_id', $this->companyAccountId)->count();
        $maintenanceCount = VehicleMaintenance::whereHas('vehicle', function($q) {
            $q->where('company_account_id', $this->companyAccountId);
        })->where('maintenance_type', 'Maintenance')->count();
        
        $reparationCount = VehicleMaintenance::whereHas('vehicle', function($q) {
            $q->where('company_account_id', $this->companyAccountId);
        })->where('maintenance_type', 'Reparation')->count();

        $this->info("📊 Final Statistics:");
        $this->info("   🏭 Total Garages: {$garageCount}");
        $this->info("   🔧 Total Maintenance Records: {$maintenanceCount}");
        $this->info("   🔨 Total Reparation Records: {$reparationCount}");
        $this->info("   🚗 Vehicles Available: {$this->vehicles->count()}");
        $this->info("   🛠️ Maintenance Operations Available: {$this->maintenanceOperations->count()}");
        $this->info('');
        $this->info('✅ All data has been created with realistic Ivory Coast context!');
    }
}
