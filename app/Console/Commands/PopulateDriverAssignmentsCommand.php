<?php

namespace App\Console\Commands;

use App\Models\CompanyAccount;
use App\Models\Driver;
use App\Models\DriverAppTransaction;
use App\Models\DriverAssignment;
use App\Models\DriverPayment;
use App\Models\Fleet;
use App\Models\Remainder;
use App\Models\Vehicle;
use App\Models\VehicleContract;
use Carbon\Carbon;
use Faker\Factory as Faker;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PopulateDriverAssignmentsCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'populate:driver-assignments 
                            {company_account_id : The company account ID}
                            {count : Number of driver assignments to create}
                            {--dry-run : Show what would be created without actually creating}';

    /**
     * The console command description.
     */
    protected $description = 'Create realistic driver assignments with related payments, transactions, and remainders over 3 months';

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

        $this->info("🏢 Company: " . ($company->company->name ?? 'N/A'));
        $this->info("🚗 Creating {$count} driver assignments with payments over 3 months...");

        // Get available drivers and vehicles
        $drivers = Driver::where('company_account_id', $companyAccountId)->where('is_active', true)->get();
        $vehicles = Vehicle::where('company_account_id', $companyAccountId)->where('is_active', true)->get();
        
        if ($drivers->isEmpty() || $vehicles->isEmpty()) {
            $this->error("❌ No active drivers or vehicles found for this company");
            $this->info("💡 Create drivers first: php artisan populate:drivers {$companyAccountId} 10");
            $this->info("💡 Create vehicles first: php artisan populate:vehicles {$companyAccountId} 10");
            return Command::FAILURE;
        }

        // Get Fleet contracts for deposit amounts
        $fleetContracts = Fleet::where('company_account_id', $companyAccountId)
            ->with('vehicleContract')
            ->get();
        
        if ($fleetContracts->isEmpty()) {
            $this->error("❌ No Fleet contracts found for deposit calculation");
            $this->info("💡 Create vehicle contracts first: php artisan populate:vehicle-contracts {$companyAccountId} 5");
            return Command::FAILURE;
        }

        $this->info("✅ Found {$drivers->count()} drivers, {$vehicles->count()} vehicles, {$fleetContracts->count()} fleet contracts");

        if ($dryRun) {
            $this->warn("🔍 DRY RUN MODE - No data will be created");
            $this->performDryRun($drivers, $vehicles, $fleetContracts, $count, $companyAccountId);
            return Command::SUCCESS;
        }

        if (!$this->confirm("Do you want to proceed with creating {$count} driver assignments and related records?")) {
            $this->info('❌ Operation cancelled by user.');
            return Command::SUCCESS;
        }

        try {
            $createdData = $this->createDriverAssignments($drivers, $vehicles, $fleetContracts, $count, $companyAccountId);
            $this->displayResults($createdData);
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("❌ Error creating driver assignments: " . $e->getMessage());
            return Command::FAILURE;
        }
    }

    /**
     * Perform dry run to show what would be created
     */
    private function performDryRun($drivers, $vehicles, $fleetContracts, int $count, string $companyAccountId): void
    {
        $this->info("\n🔍 Sample driver assignments that would be created:");
        
        // Track vehicle assignments during dry run (bootstrap from DB to avoid conflicts across runs)
        $vehicleAssignments = $this->bootstrapVehicleAssignmentsFromDb($vehicles);
        // Candidate vehicles = vehicles without any active assignment at bootstrap
        $candidateVehicles = $vehicles->filter(function ($v) use ($vehicleAssignments) {
            if (!isset($vehicleAssignments[$v->id])) return true;
            foreach ($vehicleAssignments[$v->id] as $a) {
                if (empty($a['assigned_to'])) return false; // has active
            }
            return true;
        })->values();
        
        for ($i = 1; $i <= min($count, 3); $i++) {
            if ($candidateVehicles->isEmpty()) {
                $this->line("\n⚠️ No vehicles available (all have active assignments). Skipping sample.");
                break;
            }
            $assignmentData = $this->generateAssignmentData($drivers, $candidateVehicles, $fleetContracts, $companyAccountId, $vehicleAssignments);
            
            // Track the assignment for dry run consistency
            $vehicleId = $assignmentData['vehicle']->id;
            $assignedFrom = Carbon::parse($assignmentData['assignment']['assigned_from']);
            $assignedTo = $assignmentData['assignment']['assigned_to'] ? 
                Carbon::parse($assignmentData['assignment']['assigned_to']) : null;
                
            $vehicleAssignments[$vehicleId][] = [
                'assigned_from' => $assignedFrom,
                'assigned_to' => $assignedTo,
                'status' => $assignmentData['assignment']['status']
            ];
            // If this created an active assignment, remove vehicle from candidates
            if ($assignmentData['assignment']['status'] === 'active') {
                $candidateVehicles = $candidateVehicles->reject(fn($v) => $v->id === $vehicleId)->values();
            }
            
            $this->line("\n🚗 Assignment #{$i}:");
            $this->line("   👤 Driver: {$assignmentData['driver']->full_name}");
            $this->line("   🚙 Vehicle: {$assignmentData['vehicle']->plate_number}");
            $this->line("   📅 Check-in: {$assignmentData['assignment']['assigned_from']}");
            
            if ($assignmentData['assignment']['assigned_to']) {
                $this->line("   📅 Check-out: {$assignmentData['assignment']['assigned_to']}");
                $this->line("   📊 Status: {$assignmentData['assignment']['status']} (Vehicle: Disponible)");
                $this->line("   💰 Payment: {$assignmentData['payment']['pay_amount']} XOF ({$assignmentData['payment']['status']})");
                $this->line("   🌊 Wave Transaction: {$assignmentData['transaction']['wave_transaction_id']}");
                
                if (isset($assignmentData['remainder'])) {
                    $this->line("   📋 Remainder: {$assignmentData['remainder']['amount']} XOF ({$assignmentData['remainder']['status']})");
                }
            } else {
                $this->line("   📅 Check-out: Not yet");
                $this->line("   📊 Status: {$assignmentData['assignment']['status']} (Vehicle: En service)");
                $this->line("   💰 Payment: None (check-out required)");
            }
        }

        if ($count > 3) {
            $this->info("\n... and " . ($count - 3) . " more assignments would be created");
        }
    }

    /**
     * Create driver assignments with related records
     */
    private function createDriverAssignments($drivers, $vehicles, $fleetContracts, int $count, string $companyAccountId): array
    {
        $createdData = [
            'assignments' => [],
            'payments' => [],
            'transactions' => [],
            'remainders' => []
        ];
        
        // Track vehicle assignments to prevent conflicts (bootstrap from DB to avoid conflicts across runs)
        $vehicleAssignments = $this->bootstrapVehicleAssignmentsFromDb($vehicles);
        // Candidate vehicles = vehicles without any active assignment at bootstrap
        $candidateVehicles = $vehicles->filter(function ($v) use ($vehicleAssignments) {
            if (!isset($vehicleAssignments[$v->id])) return true;
            foreach ($vehicleAssignments[$v->id] as $a) {
                if (empty($a['assigned_to'])) return false; // has active
            }
            return true;
        })->values();
        
        $progressBar = $this->output->createProgressBar($count);
        $progressBar->setFormat(' %current%/%max% [%bar%] %percent:3s%% %message%');
        
        $this->info("🚗 Creating {$count} driver assignments with related records...");
        $progressBar->start();

        DB::beginTransaction();
        
        try {
            for ($i = 1; $i <= $count; $i++) {
                $progressBar->setMessage("Creating assignment #{$i}...");
                
                // Generate assignment data with vehicle availability check from candidate set
                if ($candidateVehicles->isEmpty()) {
                    $progressBar->setMessage('No available vehicles (all active)');
                    break;
                }
                $assignmentData = $this->generateAssignmentData($drivers, $candidateVehicles, $fleetContracts, $companyAccountId, $vehicleAssignments);
                
                // Create DriverAssignment
                $assignment = DriverAssignment::create($assignmentData['assignment']);
                $createdData['assignments'][] = $assignment;
                
                // Track this vehicle assignment to prevent conflicts
                $vehicleId = $assignmentData['vehicle']->id;
                $assignedFrom = Carbon::parse($assignmentData['assignment']['assigned_from']);
                $assignedTo = $assignmentData['assignment']['assigned_to'] ? 
                    Carbon::parse($assignmentData['assignment']['assigned_to']) : null;
                    
                $vehicleAssignments[$vehicleId][] = [
                    'assigned_from' => $assignedFrom,
                    'assigned_to' => $assignedTo,
                    'status' => $assignmentData['assignment']['status']
                ];
                
                // Update vehicle status based on assignment status
                $vehicle = $assignmentData['vehicle'];
                $vehicle->status = $assignmentData['assignment']['status'] === 'active' ? 'En service' : 'Disponible';
                $vehicle->save();
                // If became active, remove from candidate set; if inactive, keep available for future non-overlap windows
                if ($assignmentData['assignment']['status'] === 'active') {
                    $candidateVehicles = $candidateVehicles->reject(fn($v) => $v->id === $vehicleId)->values();
                }
                
                // Create related records if assignment is completed (checked out)
                if ($assignmentData['assignment']['assigned_to']) {
                    // Create DriverPayment
                    $assignmentData['payment']['vehicle_id'] = $vehicle->id;
                    $payment = DriverPayment::create($assignmentData['payment']);
                    $createdData['payments'][] = $payment;
                    
                    // Create DriverAppTransaction
                    $assignmentData['transaction']['payment_id'] = $payment->id;
                    $transaction = DriverAppTransaction::create($assignmentData['transaction']);
                    $createdData['transactions'][] = $transaction;
                    
                    // Create Remainder if there's unpaid amount
                    if (isset($assignmentData['remainder'])) {
                        $assignmentData['remainder']['payment_id'] = $payment->id;
                        $assignmentData['remainder']['vehicle_id'] = $vehicle->id;
                        $remainder = Remainder::create($assignmentData['remainder']);
                        $createdData['remainders'][] = $remainder;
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
     * Bootstrap vehicle assignment map from existing DB data for the provided vehicles
     */
    private function bootstrapVehicleAssignmentsFromDb($vehicles): array
    {
        $map = [];
        if ($vehicles->isEmpty()) {
            return $map;
        }
        $vehicleIds = $vehicles->pluck('id')->all();
        // Fetch essential columns to reduce memory
        $existing = DriverAssignment::whereIn('vehicle_id', $vehicleIds)
            ->select(['vehicle_id', 'assigned_from', 'assigned_to', 'status'])
            ->orderBy('assigned_from', 'asc')
            ->get();
        foreach ($existing as $row) {
            $map[$row->vehicle_id][] = [
                'assigned_from' => Carbon::parse($row->assigned_from),
                'assigned_to' => $row->assigned_to ? Carbon::parse($row->assigned_to) : null,
                'status' => $row->status,
            ];
        }
        return $map;
    }

    /**
     * Generate realistic assignment data with proper temporal distribution
     */
    private function generateAssignmentData($drivers, $vehicles, $fleetContracts, string $companyAccountId, array $vehicleAssignments = []): array
    {
        // Random driver
        $driver = $drivers->random();

        // Generate overall allowed window (past month -> next month)
        $baseDate = Carbon::now();
        $startRange = $baseDate->copy()->subMonth(); // Past month
        $endRange = $baseDate->copy()->addMonth();   // Next month

        // Choose a vehicle that has NO active assignment already
        $vehicle = $this->findAvailableVehicle($vehicles, $vehicleAssignments);
        if (!$vehicle) {
            // No vehicle without active assignment; skip by picking any vehicle and forcing post-last window
            $vehicle = $vehicles->random();
        }

        // Determine the earliest allowed start based on this vehicle's last assignment
        $earliestStart = $startRange->copy();
        if (isset($vehicleAssignments[$vehicle->id]) && !empty($vehicleAssignments[$vehicle->id])) {
            // Get the latest assignment window for this vehicle
            $last = collect($vehicleAssignments[$vehicle->id])
                ->sortByDesc(function ($a) {
                    // Prefer assigned_to when present, otherwise assigned_from
                    return ($a['assigned_to'] ?? $a['assigned_from'])?->timestamp ?? 0;
                })
                ->first();

            // If there is any active assignment, vehicle shouldn't have been selected; safeguard
            if ($last && empty($last['assigned_to'])) {
                // Push earliest start far in the future to avoid overlap
                $earliestStart = ($last['assigned_from'] instanceof Carbon)
                    ? $last['assigned_from']->copy()->addYears(2)
                    : $baseDate->copy()->addYears(2);
            } else if ($last && !empty($last['assigned_to'])) {
                // Next assignment must start AFTER the previous checkout
                $gapHours = rand(1, 12);
                $earliestStart = $last['assigned_to']->copy()->addHours($gapHours);
            }
        }

        // Compute a check-in time not earlier than earliestStart
        $checkInCandidateStart = $earliestStart->greaterThan($startRange) ? $earliestStart : $startRange;
        $checkInWindowStartTs = $checkInCandidateStart->timestamp;
        $checkInWindowEndTs = max($checkInWindowStartTs + 3600, $endRange->timestamp); // ensure at least 1 hour window
        $checkInTime = Carbon::createFromTimestamp(rand($checkInWindowStartTs, $checkInWindowEndTs));

        // Determine if this assignment is completed (70% chance) - only if no active exists for this vehicle
        $isCompleted = $this->faker->boolean(70);
        $checkOutTime = null;
        if ($isCompleted) {
            // Checkout 2-24 hours after check-in, and not in the future
            $checkOutTime = $checkInTime->copy()->addHours(rand(2, 24));
            if ($checkOutTime->gt(Carbon::now())) {
                $maxHours = max(1, Carbon::now()->diffInHours($checkInTime));
                $checkOutTime = $checkInTime->copy()->addHours(rand(1, min($maxHours, 24)));
            }
        }

        // Find applicable fleet contract for this vehicle
        $fleetContract = $this->findFleetContractForVehicle($vehicle->id, $fleetContracts);

        // Generate assignment data
        $assignmentData = [
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'assigned_from' => $checkInTime->format('Y-m-d H:i:s'),
            'assigned_to' => $checkOutTime ? $checkOutTime->format('Y-m-d H:i:s') : null,
            'check_in_location' => $this->generateAbidjanCoordinates(),
            'check_out_location' => $checkOutTime ? $this->generateAbidjanCoordinates() : null,
            'status' => $checkOutTime ? 'inactive' : 'active',
        ];
        
        $result = [
            'driver' => $driver,
            'vehicle' => $vehicle,
            'assignment' => $assignmentData
        ];
        
        // Generate payment data if assignment is completed
        if ($checkOutTime && $fleetContract) {
            $contractData = $fleetContract->vehicleContract;
            $minAmount = $contractData->minimum_amount ?? 25000;
            $maxAmount = $contractData->maximum_amount ?? 50000;
            
            // Realistic payment completion logic: 60% fully paid, 40% partially paid
            $isFullyPaid = $this->faker->boolean(60);
            
            if ($isFullyPaid) {
                // Fully completed payment = maximum contract amount
                $payAmount = $maxAmount;
                $leftAmount = 0;
            } else {
                // Partially completed payment = random amount with remainder
                $payAmount = rand($minAmount, $maxAmount);
                $leftAmount = rand(1000, $payAmount * 0.3); // 1000-30% might be unpaid
            }
            
            // Payment status logic following PaymentController patterns
            $paymentStatus = $leftAmount > 0 ? 'partially_completed' : 'completed';
            
            $result['payment'] = [
                'driver_id' => $driver->id,
                'minimum_amount' => $minAmount,
                'maximum_amount' => $maxAmount,
                'pay_amount' => $payAmount,
                'left_amount' => $leftAmount,
                'is_regenerated' => false,
                'payment_date' => $checkOutTime->format('Y-m-d H:i:s'),
                'payment_type' => 'deposit',
                'payment_method' => 'wave',
                'payment_reference' => 'REF-' . strtoupper(Str::random(8)),
                'status' => $paymentStatus,
            ];
            
            // Transaction status logic following PaymentController patterns
            $transactionStatus = $this->faker->randomElement(['completed', 'pending', 'failed']);
            $waveTransactionId = 'WAVE-' . strtoupper(Str::random(12));
            
            $result['transaction'] = [
                'driver_id' => $driver->id,
                'amount' => $payAmount,
                'wave_transaction_id' => $waveTransactionId,
                'transaction_date' => $checkOutTime->format('Y-m-d H:i:s'),
                'status' => $transactionStatus,
                'transaction_type' => 'payment',
                'wave_launch_url' => 'https://checkout.wave.com/' . Str::random(20),
                'when_expires' => $checkOutTime->copy()->addHours(24)->format('Y-m-d H:i:s'),
                'when_completed' => $transactionStatus === 'completed' ? 
                    $checkOutTime->copy()->addMinutes(rand(5, 60))->format('Y-m-d H:i:s') : null,
                'transaction_status' => $transactionStatus === 'completed' ? 'success' : 
                    ($transactionStatus === 'pending' ? 'pending' : 'failed'),
            ];
            
            // Create remainder if there's unpaid amount
            if ($leftAmount > 0) {
                $result['remainder'] = [
                    'company_account_id' => $companyAccountId,
                    'driver_id' => $driver->id,
                    'remainder_date' => $checkOutTime->format('Y-m-d'),
                    'amount' => $leftAmount,
                    'status' => 'unpaid', // Following PaymentController pattern
                    'settle_payment_id' => null,
                ];
            }
        }
        
        return $result;
    }

    /**
     * Find a vehicle that's available during the specified time period
     */
    private function findAvailableVehicle($vehicles, array $vehicleAssignments, ?Carbon $checkInTime = null, ?Carbon $checkOutTime = null)
    {
        // A vehicle is available if it has no active (open) assignment at the moment of creation
        $availableVehicles = $vehicles->filter(function ($vehicle) use ($vehicleAssignments, $checkInTime, $checkOutTime) {
            $vehicleId = $vehicle->id;
            
            // If vehicle has no assignments yet, it's available
            if (!isset($vehicleAssignments[$vehicleId])) {
                return true;
            }
            
            // Check if the requested time period conflicts with existing assignments
            foreach ($vehicleAssignments[$vehicleId] as $assignment) {
                $assignedFrom = $assignment['assigned_from'];
                $assignedTo = $assignment['assigned_to'];
                
                // If there is an active assignment, vehicle is not available at all
                if (!$assignedTo) {
                    return false; // Vehicle is still in use until it's checked out
                }
                
                // If completed assignment exists, ensure chronological scheduling: new assigned_from must be >= last assigned_to
                if ($assignedTo && $checkInTime && $checkInTime->lt($assignedTo)) {
                    return false;
                }
            }
            
            return true; // Vehicle is available during this time period
        });
        
        return $availableVehicles->isNotEmpty() ? $availableVehicles->random() : null;
    }

    /**
     * Find fleet contract that includes the given vehicle
     */
    private function findFleetContractForVehicle(string $vehicleId, $fleetContracts)
    {
        foreach ($fleetContracts as $contract) {
            if (in_array($vehicleId, $contract->vehicle_ids ?? [])) {
                return $contract;
            }
        }
        
        // Return first contract as fallback
        return $fleetContracts->first();
    }

    /**
     * Generate realistic Abidjan coordinates
     */
    private function generateAbidjanCoordinates(): string
    {
        $lat = $this->faker->latitude(5.25, 5.45); // Abidjan latitude range
        $long = $this->faker->longitude(-4.1, -3.9); // Abidjan longitude range
        
        return $lat . ',' . $long;
    }

    /**
     * Display creation results
     */
    private function displayResults(array $createdData): void
    {
        $this->newLine();
        $this->info("🎉 Successfully created driver assignment system data!");
        
        // Summary by record type
        $this->info("📊 Created Records Summary:");
        $this->line("   🚗 Driver Assignments: " . count($createdData['assignments']));
        $this->line("   💰 Driver Payments: " . count($createdData['payments']));
        $this->line("   🌊 Wave Transactions: " . count($createdData['transactions']));
        $this->line("   📋 Remainders: " . count($createdData['remainders']));

        // Status breakdown
        $activeAssignments = collect($createdData['assignments'])->where('status', 'active')->count();
        $inactiveAssignments = collect($createdData['assignments'])->where('status', 'inactive')->count();
        
        $this->info("\n🔄 Assignment Status Summary:");
        $this->line("   ✅ Active (En service): {$activeAssignments} assignments");
        $this->line("   ⏹️ Inactive (Disponible): {$inactiveAssignments} assignments");

        // Payment status breakdown
        if (!empty($createdData['payments'])) {
            $completedPayments = collect($createdData['payments'])->where('status', 'completed')->count();
            $partialPayments = collect($createdData['payments'])->where('status', 'partially_completed')->count();
            
            $this->info("\n💰 Payment Status Summary:");
            $this->line("   ✅ Completed: {$completedPayments} payments");
            $this->line("   ⚠️ Partial: {$partialPayments} payments");
        }

        // Show sample records
        $this->info("\n📋 Sample Created Records:");
        foreach (collect($createdData['assignments'])->take(3) as $assignment) {
            $driver = Driver::find($assignment->driver_id);
            $vehicle = Vehicle::find($assignment->vehicle_id);
            
            $this->line("   🚗 {$driver->full_name} → {$vehicle->plate_number}");
            $this->line("      📅 {$assignment->assigned_from} → " . ($assignment->assigned_to ?? 'Active'));
            $this->line("      📊 Status: {$assignment->status}");
        }

        if (count($createdData['assignments']) > 3) {
            $this->info("... and " . (count($createdData['assignments']) - 3) . " more assignments");
        }

        $this->newLine();
        $this->info("✅ All data created with proper temporal distribution over 3 months!");
        $this->info("💡 Vehicle statuses updated: Active assignments = 'En service', Inactive = 'Disponible'");
    }
}
