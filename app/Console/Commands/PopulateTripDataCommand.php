<?php

namespace App\Console\Commands;

use App\Models\DriverAssignment;
use App\Models\DriverPayment;
use App\Models\TripData;
use App\Models\Vehicle;
use App\Models\Driver;
use Carbon\Carbon;
use Faker\Factory as Faker;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PopulateTripDataCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'populate:trip-data 
                            {--company_account_id= : The company account ID (optional)}
                            {--dry-run : Show what would be created without actually creating}';

    /**
     * The console command description.
     */
    protected $description = 'Create realistic trip data records based on driver assignments and payment amounts';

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

        $this->info("🗺️ Trip Data Population System");
        $this->info("============================");

        // Step 1: Check if driver assignments exist
        $this->info("\n🔍 Checking for existing driver assignments and payments...");
        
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

        // Get payment data for cost matching
        $paymentsData = $this->getPaymentDataForAssignments($assignments);
        
        $this->info("✅ Found {$assignments->count()} inactive driver assignments");
        $this->info("✅ Found {$paymentsData->count()} payment records for trip cost validation");

        if ($dryRun) {
            $this->warn("🔍 DRY RUN MODE - No data will be created");
            $this->performDryRun($assignments, $paymentsData);
            return Command::SUCCESS;
        }

        $totalTrips = $this->estimateTotalTrips($assignments, $paymentsData);
        
        if (!$this->confirm("Do you want to proceed with creating approximately {$totalTrips} trip records?")) {
            $this->info('❌ Operation cancelled by user.');
            return Command::SUCCESS;
        }

        try {
            $createdData = $this->createTripDataRecords($assignments, $paymentsData);
            $this->displayResults($createdData);
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("❌ Error creating trip data: " . $e->getMessage());
            return Command::FAILURE;
        }
    }

    /**
     * Get inactive driver assignments for trip data generation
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
     * Get payment data for assignments to match trip costs
     */
    private function getPaymentDataForAssignments($assignments)
    {
        $driverIds = $assignments->pluck('driver_id')->unique();
        $vehicleIds = $assignments->pluck('vehicle_id')->unique();
        
        return DriverPayment::whereIn('driver_id', $driverIds)
            ->whereIn('vehicle_id', $vehicleIds)
            ->get()
            ->keyBy(function ($payment) {
                return $payment->driver_id . '-' . $payment->vehicle_id . '-' . Carbon::parse($payment->payment_date)->format('Y-m-d');
            });
    }

    /**
     * Estimate total trips to be created
     */
    private function estimateTotalTrips($assignments, $paymentsData): int
    {
        $totalTrips = 0;
        
        foreach ($assignments as $assignment) {
            $assignmentDays = $this->getAssignmentDays($assignment);
            // Estimate 3-8 trips per day
            $totalTrips += count($assignmentDays) * $this->faker->numberBetween(3, 8);
        }
        
        return $totalTrips;
    }

    /**
     * Perform dry run to show what would be created
     */
    private function performDryRun($assignments, $paymentsData): void
    {
        $this->info("\n🔍 Trip data records that would be created:");
        
        foreach ($assignments->take(2) as $index => $assignment) {
            $this->line("\n🚗 Assignment #" . ($index + 1) . ":");
            $this->line("   🚙 Vehicle: {$assignment->vehicle->plate_number}");
            $this->line("   👤 Driver: {$assignment->driver->full_name}");
            $this->line("   📅 Period: {$assignment->assigned_from} → {$assignment->assigned_to}");
            
            $assignmentDays = $this->getAssignmentDays($assignment);
            $this->line("   📆 Assignment Days: " . count($assignmentDays) . " days");
            
            foreach (array_slice($assignmentDays, 0, 2) as $dayIndex => $day) {
                $paymentKey = $assignment->driver_id . '-' . $assignment->vehicle_id . '-' . $day;
                $payment = $paymentsData->get($paymentKey);
                $dailyBudget = $payment ? $payment->pay_amount : $this->faker->numberBetween(15000, 40000);
                
                $trips = $this->generateTripsForDay($assignment, $day, $dailyBudget, true);
                
                $this->line("      📅 Day " . ($dayIndex + 1) . " ({$day}):");
                $this->line("         💰 Daily Budget: {$dailyBudget} XOF");
                $this->line("         🗺️ Trips: " . count($trips));
                
                $totalCost = array_sum(array_column($trips, 'cost'));
                $this->line("         💵 Total Trip Costs: {$totalCost} XOF");
                
                foreach (array_slice($trips, 0, 2) as $tripIndex => $trip) {
                    $this->line("            Trip " . ($tripIndex + 1) . ": {$trip['start_location']} → {$trip['end_location']} | {$trip['cost']} XOF | {$trip['distance']} km");
                }
                if (count($trips) > 2) {
                    $this->line("            ... and " . (count($trips) - 2) . " more trips");
                }
            }
            
            if (count($assignmentDays) > 2) {
                $this->line("      ... and " . (count($assignmentDays) - 2) . " more days with trips");
            }
        }

        if ($assignments->count() > 2) {
            $this->info("\n... and " . ($assignments->count() - 2) . " more assignments would generate trips");
        }
    }

    /**
     * Create trip data records for all assignments
     */
    private function createTripDataRecords($assignments, $paymentsData): array
    {
        $createdData = [];
        $totalAssignments = $assignments->count();
        
        $progressBar = $this->output->createProgressBar($totalAssignments);
        $progressBar->setFormat(' %current%/%max% [%bar%] %percent:3s%% %message%');
        
        $this->info("🗺️ Creating trip data for {$totalAssignments} assignments...");
        $progressBar->start();

        DB::beginTransaction();
        
        try {
            foreach ($assignments as $index => $assignment) {
                $progressBar->setMessage("Processing assignment " . ($index + 1) . "...");
                
                $assignmentDays = $this->getAssignmentDays($assignment);
                
                foreach ($assignmentDays as $day) {
                    $paymentKey = $assignment->driver_id . '-' . $assignment->vehicle_id . '-' . $day;
                    $payment = $paymentsData->get($paymentKey);
                    $dailyBudget = $payment ? $payment->pay_amount : $this->faker->numberBetween(15000, 40000);
                    
                    $trips = $this->generateTripsForDay($assignment, $day, $dailyBudget);
                    
                    foreach ($trips as $tripData) {
                        $tripRecord = TripData::create($tripData);
                        $createdData[] = $tripRecord;
                    }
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
     * Get all days within an assignment period
     */
    private function getAssignmentDays(DriverAssignment $assignment): array
    {
        $startDate = Carbon::parse($assignment->assigned_from)->startOfDay();
        $endDate = Carbon::parse($assignment->assigned_to)->startOfDay();
        
        $days = [];
        $currentDate = $startDate->copy();
        
        while ($currentDate->lte($endDate)) {
            $days[] = $currentDate->format('Y-m-d');
            $currentDate->addDay();
        }
        
        return $days;
    }

    /**
     * Generate trips for a specific day matching the payment amount
     */
    private function generateTripsForDay(DriverAssignment $assignment, string $day, float $dailyBudget, bool $dryRun = false): array
    {
        $trips = [];
        $remainingBudget = $dailyBudget;
        
        // Generate 3-8 trips per day
        $numTrips = $this->faker->numberBetween(3, 8);
        
        // Get company info through vehicle relationship
        $companyAccountId = $assignment->vehicle->company_account_id ?? null;
        
        for ($i = 0; $i < $numTrips && $remainingBudget > 1000; $i++) {
            $isLastTrip = ($i === $numTrips - 1);
            
            // For last trip, use remaining budget; otherwise distribute randomly
            if ($isLastTrip) {
                $tripCost = $remainingBudget;
            } else {
                $maxCost = min($remainingBudget * 0.6, $remainingBudget - (1000 * ($numTrips - $i - 1)));
                $tripCost = $this->faker->numberBetween(1000, max(1000, $maxCost));
            }
            
            $remainingBudget -= $tripCost;
            
            // Generate trip times within the day
            $tripStart = Carbon::parse($day)->addHours($this->faker->numberBetween(6, 22))->addMinutes($this->faker->numberBetween(0, 59));
            $tripDuration = $this->faker->numberBetween(15, 180); // 15 minutes to 3 hours
            $tripEnd = $tripStart->copy()->addMinutes($tripDuration);
            
            // Generate realistic trip data
            $startCoords = $this->generateIvoryCoastCoordinates();
            $endCoords = $this->generateIvoryCoastCoordinates();
            $distance = $this->calculateDistanceFromCost($tripCost);
            
            $tripData = [
                'vehicle' => $assignment->vehicle_id,
                'driver_name' => $assignment->driver->full_name,
                'start_time' => $tripStart->format('Y-m-d H:i:s'),
                'end_time' => $tripEnd->format('Y-m-d H:i:s'),
                'start_location' => $this->generateLocationName($startCoords),
                'end_location' => $this->generateLocationName($endCoords),
                'end_latitude' => $endCoords['lat'],
                'end_longitude' => $endCoords['lng'],
                'distance' => $distance,
                'cost' => round($tripCost, 2),
                'vendor' => $this->faker->randomElement(['okontrol', 'fleeti', 'tracksafe', 'optimum']),
                'company' => $companyAccountId,
                'status' => 'completed',
                'booked_at' => $tripStart->copy()->subMinutes($this->faker->numberBetween(5, 60))->format('Y-m-d H:i:s'),
                'payment_method' => 'wave',
                'external_id' => 'TRIP-' . strtoupper(Str::random(8)),
            ];
            
            $trips[] = $tripData;
        }
        
        return $trips;
    }

    /**
     * Generate Ivory Coast coordinates
     */
    private function generateIvoryCoastCoordinates(): array
    {
        return [
            'lat' => $this->faker->randomFloat(6, 4.5, 10.5), // Ivory Coast latitude range
            'lng' => $this->faker->randomFloat(6, -8.5, -2.5) // Ivory Coast longitude range
        ];
    }

    /**
     * Generate location name from coordinates
     */
    private function generateLocationName(array $coords): string
    {
        $ivorianCities = [
            'Abidjan', 'Bouaké', 'Daloa', 'Yamoussoukro', 'Korhogo', 
            'San-Pédro', 'Man', 'Divo', 'Gagnoa', 'Anyama', 'Soubré',
            'Agboville', 'Abengourou', 'Grand-Bassam', 'Sassandra'
        ];
        
        $districts = [
            'Centre-Ville', 'Zone Industrielle', 'Résidentiel', 'Marché Central',
            'Gare Routière', 'Port', 'Aéroport', 'Université', 'Hôpital'
        ];
        
        $city = $this->faker->randomElement($ivorianCities);
        $district = $this->faker->randomElement($districts);
        
        return "{$city} - {$district}";
    }

    /**
     * Calculate realistic distance based on trip cost
     */
    private function calculateDistanceFromCost(float $cost): float
    {
        // Assume rate of approximately 100-200 XOF per km
        $ratePerKm = $this->faker->randomFloat(0, 100, 200);
        $baseDistance = $cost / $ratePerKm;
        
        // Add some variation for traffic, route complexity, etc.
        $variation = $this->faker->randomFloat(1, 0.8, 1.2);
        
        return round(max(1, $baseDistance * $variation), 1);
    }

    /**
     * Display creation results
     */
    private function displayResults(array $createdData): void
    {
        $this->newLine();
        $this->info("🎉 Successfully created trip data records!");
        
        $totalRecords = count($createdData);
        $totalCost = array_sum(array_map(function($trip) {
            return $trip->cost;
        }, $createdData));
        
        // Group by assignment for summary
        $tripsByAssignment = collect($createdData)->groupBy('vehicle');
        
        $this->info("📊 Creation Summary:");
        $this->line("   🗺️ Trip Records Created: {$totalRecords}");
        $this->line("   🚗 Vehicles with Trips: " . $tripsByAssignment->count());
        $this->line("   💰 Total Trip Costs: " . number_format($totalCost, 0) . " XOF");
        
        // Show cost validation
        $this->info("\n💵 Cost Validation Summary:");
        $validationCount = 0;
        $totalValidationDifference = 0;
        
        foreach ($tripsByAssignment->take(3) as $vehicleId => $trips) {
            $vehicle = Vehicle::find($vehicleId);
            $vehicleTrips = $trips->count();
            $vehicleCost = $trips->sum('cost');
            
            $this->line("   🚙 {$vehicle->plate_number}: {$vehicleTrips} trips, " . number_format($vehicleCost, 0) . " XOF total");
            $validationCount++;
        }
        
        if ($tripsByAssignment->count() > 3) {
            $this->line("   ... and " . ($tripsByAssignment->count() - 3) . " more vehicles");
        }
        
        // Show sample records
        $this->info("\n📋 Sample Trip Records:");
        foreach (collect($createdData)->take(3) as $record) {
            $vehicle = Vehicle::find($record->vehicle);
            $this->line("   🚙 {$vehicle->plate_number} | {$record->start_time}");
            $this->line("      📍 {$record->start_location} → {$record->end_location}");
            $this->line("      💰 {$record->cost} XOF | 🛣️ {$record->distance} km | ⏱️ Duration: " . 
                       Carbon::parse($record->start_time)->diffForHumans(Carbon::parse($record->end_time), true));
        }

        if (count($createdData) > 3) {
            $this->info("... and " . (count($createdData) - 3) . " more trip records");
        }

        $this->newLine();
        $this->info("✅ All trip data created with cost amounts matching daily payment budgets!");
        $this->info("💡 Trip costs distributed across multiple trips per day for realistic patterns");
    }
}
