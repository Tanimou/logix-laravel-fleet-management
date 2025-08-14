<?php

namespace App\Console\Commands;

use App\Models\DriverAssignment;
use App\Models\VehicleGpsData;
use App\Models\Vehicle;
use App\Models\CompanyAccount;
use Carbon\Carbon;
use Faker\Factory as Faker;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PopulateVehicleGpsDataCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'populate:vehicle-gps-data 
                            {--company_account_id= : The company account ID (optional)}
                            {--dry-run : Show what would be created without actually creating}';

    /**
     * The console command description.
     */
    protected $description = 'Create realistic vehicle GPS data records based on inactive driver assignments (50 points per assignment)';

    private $faker;

    public function __construct()
    {
        parent::__construct();
        $this->faker = Faker::create('fr_FR');
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $companyAccountId = $this->option('company_account_id');
        $dryRun = $this->option('dry-run');

        $this->info("🛰️ GPS Data Population System");
        $this->info("============================");

        // Step 1: Check if driver assignments exist
        $this->info("\n🔍 Checking for existing driver assignments...");
        
        $assignments = $this->getInactiveDriverAssignments($companyAccountId);
        
        if ($assignments->isEmpty()) {
            $this->warn("❌ No inactive driver assignments found!");
            
            if (!$companyAccountId) {
                $companyAccountId = $this->ask('Enter the company account ID');
            }
            
            $assignmentCount = $this->ask('How many driver assignments should be created?', '10');
            
            $this->info("🚗 Creating driver assignments first...");
            $this->call('populate:driver-assignments', [
                'company_account_id' => $companyAccountId,
                'count' => $assignmentCount
            ]);
            
            // Re-fetch assignments after creation
            $assignments = $this->getInactiveDriverAssignments($companyAccountId);
            
            if ($assignments->isEmpty()) {
                $this->error("❌ Still no inactive assignments found after creation. Exiting.");
                return Command::FAILURE;
            }
        }

        $this->info("✅ Found {$assignments->count()} inactive driver assignments for GPS data generation");

        if ($dryRun) {
            $this->warn("🔍 DRY RUN MODE - No data will be created");
            $this->performDryRun($assignments);
            return Command::SUCCESS;
        }

        if (!$this->confirm("Do you want to proceed with creating GPS data for {$assignments->count()} assignments (50 points each = " . ($assignments->count() * 50) . " total records)?")) {
            $this->info('❌ Operation cancelled by user.');
            return Command::SUCCESS;
        }

        try {
            $createdData = $this->createGpsDataRecords($assignments);
            $this->displayResults($createdData);
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("❌ Error creating GPS data: " . $e->getMessage());
            return Command::FAILURE;
        }
    }

    /**
     * Get inactive driver assignments for GPS data generation
     */
    private function getInactiveDriverAssignments(?string $companyAccountId)
    {
        $query = DriverAssignment::with(['vehicle', 'driver'])
            ->where('status', 'inactive')
            ->whereNotNull('assigned_to');

        if ($companyAccountId) {
            // Filter by company through vehicle relationship
            $query->whereHas('vehicle', function($q) use ($companyAccountId) {
                $q->where('company_account_id', $companyAccountId);
            });
        }

        return $query->orderBy('assigned_from', 'desc')->get();
    }

    /**
     * Perform dry run to show what would be created
     */
    private function performDryRun($assignments): void
    {
        $this->info("\n🔍 GPS data records that would be created:");
        
        foreach ($assignments->take(3) as $index => $assignment) {
            $this->line("\n🚗 Assignment #" . ($index + 1) . ":");
            $this->line("   🚙 Vehicle: {$assignment->vehicle->plate_number}");
            $this->line("   👤 Driver: {$assignment->driver->full_name}");
            $this->line("   📅 Period: {$assignment->assigned_from} → {$assignment->assigned_to}");
            $this->line("   📍 Check-in: {$assignment->check_in_location}");
            $this->line("   📍 Check-out: {$assignment->check_out_location}");
            $this->line("   🛰️ GPS Points: 50 records distributed over the assignment period");
            
            // Show sample GPS points
            $samplePoints = $this->generateGpsPoints($assignment, 3);
            foreach ($samplePoints as $i => $point) {
                $this->line("      Point " . ($i + 1) . ": {$point['gps_time']} | Lat: {$point['latitude']}, Lng: {$point['longitude']} | Speed: {$point['speed']} km/h");
            }
            $this->line("      ... and 47 more GPS points");
        }

        if ($assignments->count() > 3) {
            $this->info("\n... and " . ($assignments->count() - 3) . " more assignments would generate GPS data");
        }

        $totalPoints = $assignments->count() * 50;
        $this->info("\n📊 Total GPS points to be created: {$totalPoints}");
    }

    /**
     * Create GPS data records for all assignments
     */
    private function createGpsDataRecords($assignments): array
    {
        $createdData = [];
        $totalAssignments = $assignments->count();
        
        $progressBar = $this->output->createProgressBar($totalAssignments);
        $progressBar->setFormat(' %current%/%max% [%bar%] %percent:3s%% %message%');
        
        $this->info("🛰️ Creating GPS data for {$totalAssignments} assignments...");
        $progressBar->start();

        DB::beginTransaction();
        
        try {
            foreach ($assignments as $index => $assignment) {
                $progressBar->setMessage("Processing assignment " . ($index + 1) . "...");
                
                // Generate 50 GPS points for this assignment
                $gpsPoints = $this->generateGpsPoints($assignment, 50);
                
                foreach ($gpsPoints as $pointData) {
                    $gpsRecord = VehicleGpsData::create($pointData);
                    $createdData[] = $gpsRecord;
                }
                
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

        return $createdData;
    }

    /**
     * Generate GPS points for a specific assignment
     */
    private function generateGpsPoints(DriverAssignment $assignment, int $count): array
    {
        $points = [];
        
        $startTime = Carbon::parse($assignment->assigned_from);
        $endTime = Carbon::parse($assignment->assigned_to);
        $duration = $endTime->diffInMinutes($startTime);
        
        // Parse check-in and check-out locations
        $checkInCoords = $this->parseCoordinates($assignment->check_in_location);
        $checkOutCoords = $this->parseCoordinates($assignment->check_out_location);
        
        // Get company info through vehicle relationship
        $companyAccountId = $assignment->vehicle->company_account_id ?? null;
        
        // Generate GPS points distributed over time
        for ($i = 0; $i < $count; $i++) {
            // Distribute points evenly across the assignment period
            $timeOffset = ($duration / ($count - 1)) * $i;
            $pointTime = $startTime->copy()->addMinutes($timeOffset);
            
            // Generate coordinates along a path from check-in to check-out
            $progress = $count > 1 ? $i / ($count - 1) : 0;
            $coords = $this->interpolateCoordinates($checkInCoords, $checkOutCoords, $progress);
            
            // Add some randomness to simulate realistic GPS movement
            $coords = $this->addGpsNoise($coords);
            
            $points[] = [
                'vehicle' => $assignment->vehicle_id,
                'latitude' => $coords['lat'],
                'longitude' => $coords['lng'],
                'speed' => $this->generateRealisticSpeed(),
                'odometer' => $this->generateOdometer($i, $count),
                'fuel_level' => $this->generateFuelLevel($progress),
                'temperature' => $this->generateEngineTemperature(),
                'battery_percentage' => $this->faker->numberBetween(85, 100),
                'external_voltage' => $this->faker->randomFloat(2, 12.0, 14.5),
                'gps_time' => $pointTime->format('Y-m-d H:i:s'),
                'status' => 'active',
                'ac_status' => $this->faker->randomElement(['on', 'off']),
                'door_status' => json_encode(['driver' => 'closed', 'passenger' => 'closed']),
                'location' => $this->generateLocationName($coords),
                'poi' => null,
                'ign_status' => 'on',
                'angle' => $this->faker->numberBetween(0, 359),
                'vendor' => $this->faker->randomElement(['okontrol', 'fleeti', 'tracksafe', 'optimum']),
                'company' => $companyAccountId,
            ];
        }
        
        return $points;
    }

    /**
     * Parse coordinate string "lat,lng" into array
     */
    private function parseCoordinates(string $coordinateString): array
    {
        $coords = explode(',', $coordinateString);
        return [
            'lat' => floatval(trim($coords[0] ?? 5.3)),
            'lng' => floatval(trim($coords[1] ?? -4.0))
        ];
    }

    /**
     * Interpolate between two coordinate points
     */
    private function interpolateCoordinates(array $start, array $end, float $progress): array
    {
        return [
            'lat' => $start['lat'] + ($end['lat'] - $start['lat']) * $progress,
            'lng' => $start['lng'] + ($end['lng'] - $start['lng']) * $progress
        ];
    }

    /**
     * Add GPS noise for realistic movement
     */
    private function addGpsNoise(array $coords): array
    {
        // Add small random variations (within ~100 meters)
        $latNoise = $this->faker->randomFloat(6, -0.001, 0.001);
        $lngNoise = $this->faker->randomFloat(6, -0.001, 0.001);
        
        return [
            'lat' => max(4.5, min(6.0, $coords['lat'] + $latNoise)), // Keep within Ivory Coast bounds
            'lng' => max(-8.5, min(-2.5, $coords['lng'] + $lngNoise))
        ];
    }

    /**
     * Generate realistic vehicle speed
     */
    private function generateRealisticSpeed(): int
    {
        // 80% of the time normal city speed, 20% highway speed (integer values)
        return $this->faker->boolean(80) 
            ? $this->faker->numberBetween(0, 60)    // City speed 0-60 km/h
            : $this->faker->numberBetween(60, 120); // Highway speed 60-120 km/h
    }

    /**
     * Generate odometer reading
     */
    private function generateOdometer(int $point, int $totalPoints): int
    {
        // Simulate progressive distance traveled (integer values)
        $baseKm = $this->faker->numberBetween(50000, 200000); // Base odometer
        $tripDistance = intval(($point / $totalPoints) * $this->faker->numberBetween(50, 300)); // Trip distance
        return $baseKm + $tripDistance;
    }

    /**
     * Generate fuel level based on trip progress
     */
    private function generateFuelLevel(float $progress): int
    {
        // Fuel decreases slightly over the trip (integer percentage)
        $startFuel = $this->faker->numberBetween(70, 100);
        $consumption = intval($progress * $this->faker->numberBetween(10, 30));
        return max(10, $startFuel - $consumption);
    }

    /**
     * Generate engine temperature
     */
    private function generateEngineTemperature(): int
    {
        return $this->faker->numberBetween(85, 105); // Normal engine temp range (integer)
    }

    /**
     * Generate location name from coordinates
     */
    private function generateLocationName(array $coords): string
    {
        $ivorianCities = [
            'Abidjan', 'Bouaké', 'Daloa', 'Yamoussoukro', 'Korhogo', 
            'San-Pédro', 'Man', 'Divo', 'Gagnoa', 'Anyama'
        ];
        
        $city = $this->faker->randomElement($ivorianCities);
        $district = $this->faker->randomElement(['Centre', 'Nord', 'Sud', 'Est', 'Ouest']);
        
        return "{$city} - {$district}";
    }

    /**
     * Display creation results
     */
    private function displayResults(array $createdData): void
    {
        $this->newLine();
        $this->info("🎉 Successfully created GPS data records!");
        
        $totalRecords = count($createdData);
        $assignmentCount = $totalRecords / 50;
        
        $this->info("📊 Creation Summary:");
        $this->line("   🛰️ GPS Records Created: {$totalRecords}");
        $this->line("   🚗 Assignments Covered: {$assignmentCount}");
        $this->line("   📍 Points per Assignment: 50");
        
        // Show sample records
        $this->info("\n📋 Sample GPS Records:");
        foreach (collect($createdData)->take(3) as $record) {
            $vehicle = Vehicle::find($record->vehicle);
            $this->line("   🚙 {$vehicle->plate_number} | {$record->gps_time} | Lat: {$record->latitude}, Lng: {$record->longitude}");
            $this->line("      Speed: {$record->speed} km/h | Fuel: {$record->fuel_level}% | Location: {$record->location}");
        }

        if (count($createdData) > 3) {
            $this->info("... and " . (count($createdData) - 3) . " more GPS records");
        }

        $this->newLine();
        $this->info("✅ All GPS data created with realistic telemetry and Ivory Coast coordinates!");
        $this->info("💡 GPS points distributed evenly across each assignment time period");
    }
}
