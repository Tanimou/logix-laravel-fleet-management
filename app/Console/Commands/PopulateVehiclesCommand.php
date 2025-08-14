<?php

namespace App\Console\Commands;

use App\Enums\VehicleCategoryEnum;
use App\Models\CompanyAccount;
use App\Models\Vehicle;
use App\Models\VehicleBrand;
use App\Models\VehicleModel;
use App\Models\VehicleType;
use App\Models\VehicleOwner;
use App\Models\GpsProviderCompany;
use App\Models\TripVendorCompany;
use App\Services\QRCodeService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Faker\Factory as Faker;

class PopulateVehiclesCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'vehicles:populate 
                          {company_account_id : The company account ID}
                          {vehicle_category : Vehicle category (vtc or truck)}
                          {count=10 : Number of vehicles to create}
                          {--dry-run : Show what would be created without actually creating}';

    /**
     * The console command description.
     */
    protected $description = 'Populate vehicles with category-consistent types, brands, and models';

    private $faker;
    private $qrCodeService;

    public function __construct(QRCodeService $qrCodeService)
    {
        parent::__construct();
        $this->faker = Faker::create('fr_FR'); // French locale for realistic data
        $this->qrCodeService = $qrCodeService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $companyAccountId = $this->argument('company_account_id');
        $vehicleCategory = $this->argument('vehicle_category');
        $count = (int) $this->argument('count');
        $dryRun = $this->option('dry-run');

        // Validate inputs
        if (!$this->validateInputs($companyAccountId, $vehicleCategory, $count)) {
            return Command::FAILURE;
        }

        try {
            $category = VehicleCategoryEnum::from($vehicleCategory);
            
            $this->info("🚀 Starting vehicle population process...");
            $this->info("📊 Company Account ID: {$companyAccountId}");
            $this->info("🚗 Vehicle Category: {$category->value}");
            $this->info("🔢 Count: {$count}");
            $this->info("🔍 Mode: " . ($dryRun ? 'DRY RUN (no actual creation)' : 'LIVE (will create vehicles)'));
            
            $this->newLine();

            // Get category-filtered data
            $this->line('📋 Fetching category-filtered data...');
            $categoryData = $this->getCategoryFilteredData($category);
            
            // Get additional data for vehicle relationships
            $additionalData = $this->getAdditionalData($companyAccountId);
            
            if (!$this->validateCategoryData($categoryData, $category)) {
                return Command::FAILURE;
            }

            $this->displayAvailableData($categoryData, $additionalData, $category);

            if ($dryRun) {
                $this->performDryRun($categoryData, $additionalData, $category, $count, $companyAccountId);
                return Command::SUCCESS;
            }

            // Confirm creation
            if (!$this->confirm("Do you want to proceed with creating {$count} {$category->value} vehicles?")) {
                $this->info('❌ Operation cancelled by user.');
                return Command::SUCCESS;
            }

            // Create vehicles
            $createdVehicles = $this->createVehicles($categoryData, $additionalData, $category, $count, $companyAccountId);
            
            $this->displayCreationSummary($createdVehicles, $category);
            
            return Command::SUCCESS;

        } catch (\Exception $e) {
            $this->error("❌ Error: " . $e->getMessage());
            $this->error("🐛 Trace: " . $e->getTraceAsString());
            return Command::FAILURE;
        }
    }

    /**
     * Validate command inputs
     */
    private function validateInputs(string $companyAccountId, string $vehicleCategory, int $count): bool
    {
        // Validate company account
        if (!CompanyAccount::find($companyAccountId)) {
            $this->error("❌ Company account '{$companyAccountId}' not found.");
            return false;
        }

        // Validate vehicle category
        if (!in_array($vehicleCategory, ['vtc', 'truck'])) {
            $this->error("❌ Invalid vehicle category. Must be 'vtc' or 'truck'.");
            return false;
        }

        // Validate count
        if ($count < 1 || $count > 1000) {
            $this->error("❌ Count must be between 1 and 1000.");
            return false;
        }

        return true;
    }

    /**
     * Get category-filtered types, brands, and models
     */
    private function getCategoryFilteredData(VehicleCategoryEnum $category): array
    {
        $types = VehicleType::category($category)->get();
        $brands = VehicleBrand::category($category)->with('vehicleType')->get();
        $models = VehicleModel::category($category)->with(['vehicleBrand', 'vehicleType'])->get();

        return [
            'types' => $types,
            'brands' => $brands,
            'models' => $models,
        ];
    }

    /**
     * Get additional data for vehicle relationships
     */
    private function getAdditionalData(string $companyAccountId): array
    {
        return [
            'vehicle_owners' => VehicleOwner::where('company_account_id', $companyAccountId)->get(),
            'gps_providers' => GpsProviderCompany::all(),
            'trip_vendors' => TripVendorCompany::all(),
        ];
    }

    /**
     * Validate that we have sufficient category data
     */
    private function validateCategoryData(array $categoryData, VehicleCategoryEnum $category): bool
    {
        if ($categoryData['types']->isEmpty()) {
            $this->error("❌ No vehicle types found for category '{$category->value}'. Please seed vehicle types first.");
            return false;
        }

        if ($categoryData['brands']->isEmpty()) {
            $this->error("❌ No vehicle brands found for category '{$category->value}'. Please seed vehicle brands first.");
            return false;
        }

        if ($categoryData['models']->isEmpty()) {
            $this->error("❌ No vehicle models found for category '{$category->value}'. Please seed vehicle models first.");
            return false;
        }

        return true;
    }

    /**
     * Display available data for the category
     */
    private function displayAvailableData(array $categoryData, array $additionalData, VehicleCategoryEnum $category): void
    {
        $this->info("✅ Available data for '{$category->value}' category:");
        $this->line("   🔧 Vehicle Types: " . $categoryData['types']->count());
        $this->line("   🏭 Vehicle Brands: " . $categoryData['brands']->count());
        $this->line("   🚗 Vehicle Models: " . $categoryData['models']->count());
        $this->line("   👤 Vehicle Owners: " . $additionalData['vehicle_owners']->count());
        $this->line("   📍 GPS Providers: " . $additionalData['gps_providers']->count());
        $this->line("   🛣️  Trip Vendors: " . $additionalData['trip_vendors']->count());
        $this->newLine();
    }

    /**
     * Perform a dry run to show what would be created
     */
    private function performDryRun(array $categoryData, array $additionalData, VehicleCategoryEnum $category, int $count, string $companyAccountId): void
    {
        $this->info('🔍 DRY RUN - Preview of vehicles that would be created:');
        $this->newLine();

        for ($i = 1; $i <= min($count, 5); $i++) { // Show max 5 examples
            $vehicleData = $this->generateVehicleData($categoryData, $additionalData, $category, $companyAccountId);
            
            $this->line("📋 Vehicle #{$i}:");
            $this->line("   🚗 Category: {$vehicleData['vehicle_category']->value}");
            $this->line("   📋 Plate: {$vehicleData['plate_number']}");
            $this->line("   🔧 Type: {$vehicleData['type_name']}");
            $this->line("   🏭 Brand: {$vehicleData['brand_name']}");
            $this->line("   🚙 Model: {$vehicleData['model_name']}");
            $this->line("   🔍 VIN: {$vehicleData['vin_number']}");
            if (isset($vehicleData['owner_name'])) {
                $this->line("   👤 Owner: {$vehicleData['owner_name']}");
            }
            if (isset($vehicleData['gps_provider_name'])) {
                $this->line("   📍 GPS: {$vehicleData['gps_provider_name']}");
            }
            if (isset($vehicleData['trip_vendor_name'])) {
                $this->line("   🛣️  Trip Vendor: {$vehicleData['trip_vendor_name']}");
            }
            $this->line("   📱 QR Code: Would be generated");
            $this->newLine();
        }

        if ($count > 5) {
            $this->line("   ... and " . ($count - 5) . " more vehicles");
        }
    }

    /**
     * Create vehicles with realistic data
     */
    private function createVehicles(array $categoryData, array $additionalData, VehicleCategoryEnum $category, int $count, string $companyAccountId): array
    {
        $createdVehicles = [];
        $progressBar = $this->output->createProgressBar($count);
        $progressBar->setFormat(' %current%/%max% [%bar%] %percent:3s%% %message%');
        
        $this->info("🏭 Creating {$count} vehicles...");
        $progressBar->start();

        DB::beginTransaction();
        
        try {
            for ($i = 1; $i <= $count; $i++) {
                $progressBar->setMessage("Creating vehicle #{$i}...");
                
                $vehicleData = $this->generateVehicleData($categoryData, $additionalData, $category, $companyAccountId);
                
                $vehicle = Vehicle::create($vehicleData);
                
                // Generate QR code for the vehicle
                $progressBar->setMessage("Generating QR code for vehicle #{$i}...");
                $qrPath = $this->qrCodeService->generateQrCode($vehicle->toArray());
                if ($qrPath) {
                    $vehicle->qr_code = $qrPath;
                    $vehicle->save();
                }
                
                $createdVehicles[] = $vehicle;
                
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

        return $createdVehicles;
    }

    /**
     * Generate realistic vehicle data with category consistency
     */
    private function generateVehicleData(array $categoryData, array $additionalData, VehicleCategoryEnum $category, string $companyAccountId): array
    {
        // Randomly select from category-filtered data
        $type = $categoryData['types']->random();
        $brand = $categoryData['brands']->where('type_id', $type->id)->first() 
                ?? $categoryData['brands']->random();
        $model = $categoryData['models']->where('brand_id', $brand->id)->first() 
                ?? $categoryData['models']->random();

        // Randomly assign vehicle owner (if any exist)
        $vehicleOwner = $additionalData['vehicle_owners']->isNotEmpty() 
            ? $additionalData['vehicle_owners']->random() 
            : null;

        // Randomly assign GPS provider (if any exist)
        $gpsProvider = $additionalData['gps_providers']->isNotEmpty() 
            ? $additionalData['gps_providers']->random() 
            : null;

        // Randomly assign trip vendor (if any exist)
        $tripVendor = $additionalData['trip_vendors']->isNotEmpty() 
            ? $additionalData['trip_vendors']->random() 
            : null;

        // Generate realistic data based on category
        $plateNumber = $this->generatePlateNumber($category);
        $vinNumber = $this->generateVinNumber();
        
        $vehicleData = [
            'company_account_id' => $companyAccountId,
            'vehicle_category' => $category,
            'vehicle_type_id' => $type->id,
            'vehicle_brand_id' => $brand->id,
            'vehicle_model_id' => $model->id,
            'plate_number' => $plateNumber,
            'vin_number' => $vinNumber,
            'engine_type' => $this->generateEngineType($category),
            'status' => 'active',
            'vehicle_state' => 'operational',
            'is_active' => true,
            
            // For display purposes (not saved to DB)
            'type_name' => $type->name,
            'brand_name' => $brand->name,
            'model_name' => $model->name,
        ];

        // Add vehicle owner if available
        if ($vehicleOwner) {
            $vehicleData['vehicle_owner'] = $vehicleOwner->id;
            $vehicleData['owner_name'] = $vehicleOwner->owner_name;
        }

        // Add GPS provider if available
        if ($gpsProvider) {
            $vehicleData['gps_vendor'] = $gpsProvider->id;
            $vehicleData['gps_provider_name'] = $gpsProvider->name;
        }

        // Add trip vendor if available
        if ($tripVendor) {
            $vehicleData['trip_vendor'] = $tripVendor->id;
            $vehicleData['trip_vendor_name'] = $tripVendor->name;
        }

        return $vehicleData;
    }

    /**
     * Generate realistic French plate number
     */
    private function generatePlateNumber(VehicleCategoryEnum $category): string
    {
        // French format: XX-123-XX or 123-XXX-12
        $format = $this->faker->randomElement(['old', 'new']);
        
        if ($format === 'new') {
            // New format: XX-123-XX
            return strtoupper($this->faker->lexify('??')) . '-' . 
                   $this->faker->numberBetween(100, 999) . '-' .
                   strtoupper($this->faker->lexify('??'));
        } else {
            // Old format: 123-XXX-12  
            return $this->faker->numberBetween(100, 999) . '-' .
                   strtoupper($this->faker->lexify('???')) . '-' .
                   $this->faker->numberBetween(10, 99);
        }
    }

    /**
     * Generate realistic VIN number
     */
    private function generateVinNumber(): string
    {
        return strtoupper($this->faker->bothify('?##?#?#?#?##?#####'));
    }

    /**
     * Generate engine type based on category
     */
    private function generateEngineType(VehicleCategoryEnum $category): string
    {
        if ($category === VehicleCategoryEnum::VTC) {
            return $this->faker->randomElement(['petrol', 'diesel', 'hybrid', 'electric']);
        } else { // TRUCK
            return $this->faker->randomElement(['diesel', 'gas', 'hybrid']);
        }
    }

    /**
     * Display creation summary
     */
    private function displayCreationSummary(array $createdVehicles, VehicleCategoryEnum $category): void
    {
        $this->newLine();
        $this->info("🎉 Successfully created " . count($createdVehicles) . " vehicles!");
        $this->info("📊 Summary:");
        $this->line("   🚗 Category: {$category->value}");
        $this->line("   🔢 Total Created: " . count($createdVehicles));
        
        // Group by type/brand/model for summary
        $summary = collect($createdVehicles)->groupBy(function ($vehicle) {
            return $vehicle->vehicleType->name . ' / ' . 
                   $vehicle->vehicleBrand->name . ' / ' . 
                   $vehicle->vehicleModel->name;
        });

        $this->line("   📋 Breakdown:");
        foreach ($summary as $typeModelBrand => $vehicles) {
            $this->line("      • {$typeModelBrand}: " . count($vehicles) . " vehicles");
        }

        $this->newLine();
        $this->info("✅ All vehicles have been created with category-consistent relationships!");
    }
}
