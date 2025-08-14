<?php

namespace App\Console\Commands;

use App\Models\CompanyAccount;
use App\Models\VehicleOwner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Faker\Factory as Faker;

class PopulateVehicleOwnersCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'populate:vehicle-owners 
                            {company_account_id : The company account ID}
                            {count : Number of vehicle owners to create}
                            {--dry-run : Show what would be created without actually creating}';

    /**
     * The console command description.
     */
    protected $description = 'Create vehicle owners for a specific company';

    private $faker;

    public function __construct()
    {
        parent::__construct();
        $this->faker = Faker::create('fr_FR'); // French faker for realistic French names
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $companyAccountId = $this->argument('company_account_id');
        $count = (int) $this->argument('count');
        $dryRun = $this->option('dry-run');

        if ($count <= 0) {
            $this->error('Count must be greater than 0');
            return 1;
        }

        // Validate company exists
        $company = CompanyAccount::find($companyAccountId);
        if (!$company) {
            $this->error("Company with ID {$companyAccountId} not found");
            return 1;
        }

        $this->info("Company: {$company->company_name}");
        $this->info("Creating {$count} vehicle owners...");

        if ($dryRun) {
            $this->warn("DRY RUN MODE - No data will be created");
            $this->showSampleData($count);
            return 0;
        }

        $this->info('Starting vehicle owner creation...');
        $bar = $this->output->createProgressBar($count);
        $bar->start();

        DB::beginTransaction();
        
        try {
            $createdOwners = [];

            for ($i = 0; $i < $count; $i++) {
                $vehicleOwner = $this->createVehicleOwner($companyAccountId);
                $createdOwners[] = $vehicleOwner;
                $bar->advance();
            }

            DB::commit();
            
            $bar->finish();
            $this->newLine(2);
            $this->info("✅ Successfully created {$count} vehicle owners");
            
            // Show sample of created owners
            $this->table(
                ['ID', 'Name', 'Email', 'Phone'],
                collect($createdOwners)->take(5)->map(function ($owner) {
                    return [
                        Str::limit($owner->id, 8) . '...',
                        $owner->owner_name,
                        $owner->email,
                        $owner->owner_phone_number,
                    ];
                })->toArray()
            );

            if (count($createdOwners) > 5) {
                $this->info("... and " . (count($createdOwners) - 5) . " more vehicle owners");
            }

            return 0;

        } catch (\Exception $e) {
            DB::rollback();
            $bar->finish();
            $this->newLine();
            $this->error("❌ Error creating vehicle owners: " . $e->getMessage());
            return 1;
        }
    }

    /**
     * Create a single vehicle owner
     */
    private function createVehicleOwner(string $companyAccountId): VehicleOwner
    {
        $firstName = $this->faker->firstName;
        $lastName = $this->faker->lastName;
        $fullName = $firstName . ' ' . $lastName;
        
        $vehicleOwnerData = [
            'id' => (string) Str::uuid(),
            'company_account_id' => $companyAccountId,
            'owner_name' => $fullName,
            'email' => strtolower($firstName . '.' . $lastName . '+' . Str::random(4) . '@yopmail.com'),
            'owner_phone_number' => $this->faker->phoneNumber,
            'is_active' => true,
            'owner_type' => \App\Enums\OwnerTypeEnum::INDIVIDUAL,
            'owner_password' => Hash::make('password123'), // Default password
        ];

        return VehicleOwner::create($vehicleOwnerData);
}

    /**
     * Show sample data for dry run
     */
    private function showSampleData(int $count): void
    {
        $this->info("\nSample vehicle owners that would be created:");
        
        $sampleData = [];
        for ($i = 0; $i < min($count, 5); $i++) {
            $firstName = $this->faker->firstName;
            $lastName = $this->faker->lastName;
            $fullName = $firstName . ' ' . $lastName;
            
            $sampleData[] = [
                'Name' => $fullName,
                'Email' => strtolower($firstName . '.' . $lastName . '+xxxx@yopmail.com'),
                'Phone' => $this->faker->phoneNumber,
                'Type' => 'Individual',
            ];
        }

        $this->table(
            ['Name', 'Email', 'Phone', 'Type'],
            $sampleData
        );

        if ($count > 5) {
            $this->info("... and " . ($count - 5) . " more would be created");
        }
    }
}
