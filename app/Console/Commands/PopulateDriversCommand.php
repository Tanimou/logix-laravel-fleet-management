<?php

namespace App\Console\Commands;

use App\Models\CompanyAccount;
use App\Models\Driver;
use App\Services\PhoneNumberService;
use Carbon\Carbon;
use Faker\Factory as Faker;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PopulateDriversCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'populate:drivers 
                            {company_account_id : The company account ID}
                            {count : Number of drivers to create}
                            {--dry-run : Show what would be created without actually creating}';

    /**
     * The console command description.
     */
    protected $description = 'Create realistic drivers with Ivory Coast phone numbers and matching usernames';

    private $faker;

    public function __construct()
    {
        parent::__construct();
        $this->faker = Faker::create('fr_FR'); // French faker for realistic Ivorian names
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

        $this->info("🏢 Company: " . ($company->company->name ?? 'N/A'));
        $this->info("👥 Creating {$count} drivers with CI phone numbers...");

        if ($dryRun) {
            $this->warn("🔍 DRY RUN MODE - No data will be created");
            $this->performDryRun($count, $companyAccountId);
            return Command::SUCCESS;
        }

        if (!$this->confirm("Do you want to proceed with creating {$count} drivers?")) {
            $this->info('❌ Operation cancelled by user.');
            return Command::SUCCESS;
        }

        try {
            $createdDrivers = $this->createDrivers($count, $companyAccountId);
            $this->displayResults($createdDrivers);
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("❌ Error creating drivers: " . $e->getMessage());
            return Command::FAILURE;
        }
    }

    /**
     * Perform dry run to show what would be created
     */
    private function performDryRun(int $count, string $companyAccountId): void
    {
        $this->info("\n🔍 Sample drivers that would be created:");
        
        for ($i = 1; $i <= min($count, 3); $i++) {
            $driverData = $this->generateDriverData($companyAccountId);
            
            $this->line("\n👤 Driver #{$i}:");
            $this->line("   📝 Name: {$driverData['full_name']}");
            $this->line("   📱 Phone: {$driverData['phone_number']} (username: {$driverData['username']})");
            $this->line("   🆔 CNI: {$driverData['cni_number']}");
            $this->line("   🚗 PC: {$driverData['pc_number']} (Category: {$driverData['pc_category']})");
            $this->line("   📍 Address: {$driverData['address']}");
            $this->line("   📧 Email: {$driverData['email']}");
        }

        if ($count > 3) {
            $this->info("\n... and " . ($count - 3) . " more drivers would be created");
        }
    }

    /**
     * Create drivers
     */
    private function createDrivers(int $count, string $companyAccountId): array
    {
        $createdDrivers = [];
        $progressBar = $this->output->createProgressBar($count);
        $progressBar->setFormat(' %current%/%max% [%bar%] %percent:3s%% %message%');
        
        $this->info("👥 Creating {$count} drivers...");
        $progressBar->start();

        DB::beginTransaction();
        
        try {
            for ($i = 1; $i <= $count; $i++) {
                $progressBar->setMessage("Creating driver #{$i}...");
                
                // Generate driver data with phone number validation
                $driverData = $this->generateDriverData($companyAccountId);
                
                // Create driver
                $driver = Driver::create($driverData);
                
                $createdDrivers[] = $driver;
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

        return $createdDrivers;
    }

    /**
     * Generate realistic driver data with validated CI phone numbers
     */
    private function generateDriverData(string $companyAccountId): array
    {
        // Generate a valid CI phone number with retry logic
        $phoneNumber = $this->generateValidCIPhoneNumber();
        
        // Generate realistic Ivorian names
        $firstName = $this->faker->firstName;
        $lastName = $this->faker->lastName;
        $fullName = $firstName . ' ' . $lastName;
        
        // Generate CNI number (Ivorian format: 2 letters + 8 digits)
        $cniNumber = $this->faker->regexify('[A-Z]{2}[0-9]{8}');
        
        // Generate PC (Permis de Conduire) number
        $pcNumber = $this->faker->regexify('PC[0-9]{8}');
        
        // Generate realistic Abidjan addresses
        $addresses = [
            'Cocody, Abidjan',
            'Plateau, Abidjan', 
            'Marcory, Abidjan',
            'Treichville, Abidjan',
            'Adjamé, Abidjan',
            'Yopougon, Abidjan',
            'Koumassi, Abidjan',
            'Port-Bouët, Abidjan',
            'Abobo, Abidjan',
            'Attécoubé, Abidjan',
        ];
        
        // Generate coordinates around Abidjan area
        $lat = $this->faker->latitude(5.25, 5.45); // Abidjan latitude range
        $long = $this->faker->longitude(-4.1, -3.9); // Abidjan longitude range
        
        // PC categories for drivers
        $pcCategories = ['A', 'B', 'C', 'D', 'E'];
        
        // PC delivery places in Côte d'Ivoire
        $deliveryLieux = [
            'Abidjan',
            'Bouaké', 
            'Daloa',
            'Yamoussoukro',
            'San-Pédro',
            'Korhogo',
            'Man',
            'Gagnoa',
        ];

        return [
            'company_account_id' => $companyAccountId,
            'full_name' => $fullName,
            'cni_number' => $cniNumber,
            'pc_number' => $pcNumber,
            'email' => strtolower($firstName . '.' . $lastName) . '@example.com',
            'pc_category' => $this->faker->randomElement($pcCategories),
            'pc_delivery_date' => Carbon::now()->subYears(rand(1, 10))->format('Y-m-d'),
            'pc_delivery_lieu' => $this->faker->randomElement($deliveryLieux),
            'pc_validity_duration' => rand(5, 15), // years
            'address' => $this->faker->randomElement($addresses),
            'lat' => $lat,
            'long' => $long,
            'username' => $phoneNumber, // Username equals phone number as requested
            'password_hash' => password_hash('driver123', PASSWORD_BCRYPT), // Default password
            'phone_number' => $phoneNumber,
            'is_active' => true,
        ];
    }

    /**
     * Generate a valid CI phone number with retry logic
     */
    private function generateValidCIPhoneNumber(): string
    {
        $maxAttempts = 10;
        $attempt = 0;
        
        // CI mobile prefixes: 05, 07, 08, 09
        $prefixes = ['05', '07', '08', '09'];
        
        while ($attempt < $maxAttempts) {
            // Generate 10-digit number: prefix + 8 random digits
            $prefix = $this->faker->randomElement($prefixes);
            $rawNumber = $prefix . $this->faker->numerify('########');
            
            // Validate with PhoneNumberService
            $formattedNumber = PhoneNumberService::verifyAndFormatPhoneNumber($rawNumber, 'CI');
            
            if ($formattedNumber !== null) {
                return $formattedNumber;
            }
            
            $attempt++;
        }
        
        // Fallback to a known valid pattern if all attempts fail
        return PhoneNumberService::verifyAndFormatPhoneNumber('0712345678', 'CI') ?? '+225 07 12 34 5678';
    }

    /**
     * Display creation results
     */
    private function displayResults(array $createdDrivers): void
    {
        $this->newLine();
        $this->info("🎉 Successfully created " . count($createdDrivers) . " drivers!");
        
        // Summary by PC category
        $pcCategorySummary = collect($createdDrivers)->groupBy('pc_category');
        $this->info("🚗 PC Category Summary:");
        foreach ($pcCategorySummary as $category => $drivers) {
            $categoryIcon = match($category) {
                'A' => '🏍️',
                'B' => '🚗',
                'C' => '🚛',
                'D' => '🚌',
                'E' => '🚚',
                default => '🚗'
            };
            $this->line("   {$categoryIcon} Category {$category}: " . count($drivers) . " drivers");
        }

        // Show sample drivers
        $this->info("\n📋 Sample Created Drivers:");
        foreach (collect($createdDrivers)->take(3) as $driver) {
            $this->line("   👤 {$driver->full_name}");
            $this->line("      📱 {$driver->phone_number} (username: {$driver->username})");
            $this->line("      🆔 CNI: {$driver->cni_number} | 🚗 PC: {$driver->pc_number}");
            $this->line("      📍 {$driver->address}");
        }

        if (count($createdDrivers) > 3) {
            $this->info("... and " . (count($createdDrivers) - 3) . " more drivers");
        }

        $this->newLine();
        $this->info("✅ All drivers have CI phone numbers and matching usernames!");
        $this->info("🔑 Default password for all drivers: 'driver123'");
    }
}
