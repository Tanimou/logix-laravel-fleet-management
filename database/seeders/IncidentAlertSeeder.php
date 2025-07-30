<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\IncidentAlert;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\CompanyAccount;
use Carbon\Carbon;

class IncidentAlertSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get existing drivers, vehicles, and company accounts
        $drivers = Driver::take(10)->get();
        $vehicles = Vehicle::take(10)->get();
        $companyAccounts = CompanyAccount::take(3)->get();

        if ($drivers->isEmpty() || $vehicles->isEmpty() || $companyAccounts->isEmpty()) {
            $this->command->warn('Not enough data to seed incident alerts. Make sure you have drivers, vehicles, and company accounts.');
            return;
        }

        // Alert categories with different probabilities
        $alertCategories = [
            IncidentAlert::ALERT_SPEED_LIMIT => 0.4, // 40% chance
            IncidentAlert::ALERT_WORKING_ZONE => 0.25, // 25% chance
            IncidentAlert::ALERT_PARKING_ZONE => 0.15, // 15% chance
            IncidentAlert::ALERT_AFTER_HOURS => 0.1, // 10% chance
            IncidentAlert::ALERT_LATE_START => 0.08, // 8% chance
            IncidentAlert::ALERT_ABSENT_DRIVER => 0.02, // 2% chance
        ];

        // Create incident alerts for the last 30 days
        $startDate = Carbon::now()->subDays(30);
        $endDate = Carbon::now();

        $this->command->info('Creating incident alerts for the last 30 days...');

        foreach ($drivers as $driver) {
            // Get vehicles that belong to the same company as the driver
            $driverCompanyVehicles = $vehicles->filter(function ($vehicle) use ($driver) {
                return $vehicle->company_account_id === $driver->company_account_id;
            });

            if ($driverCompanyVehicles->isEmpty()) {
                // Skip this driver if no vehicles available in their company
                continue;
            }

            // Random vehicle assignment from the same company
            $vehicle = $driverCompanyVehicles->random();
            
            // Get the company account for this driver
            $companyAccount = $companyAccounts->firstWhere('id', $driver->company_account_id);
            if (!$companyAccount) {
                // Skip if company account not found
                continue;
            }

            // Generate alerts with varying intensity per driver
            $driverIntensity = rand(1, 5); // 1 = very few alerts, 5 = many alerts
            
            for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                // Not every driver has alerts every day
                if (rand(1, 100) > (20 * $driverIntensity)) {
                    continue;
                }

                foreach ($alertCategories as $category => $probability) {
                    // Random chance for each alert type
                    if (rand(1, 100) <= ($probability * 100 * $driverIntensity / 5)) {
                        // Random alert count (1-3 alerts per day per category)
                        $alertCount = rand(1, 3);
                        
                        // Create or update incident alert
                        $existingAlert = IncidentAlert::where([
                            'driver_id' => $driver->id,
                            'vehicle_id' => $vehicle->id,
                            'alert_category' => $category,
                            'alert_date' => $date->toDateString(),
                        ])->first();

                        if ($existingAlert) {
                            $existingAlert->increment('alert_count', $alertCount);
                        } else {
                            IncidentAlert::create([
                                'driver_id' => $driver->id,
                                'vehicle_id' => $vehicle->id,
                                'company_account_id' => $driver->company_account_id, // Use driver's company
                                'alert_category' => $category,
                                'alert_count' => $alertCount,
                                'alert_date' => $date->toDateString(),
                                'alert_details' => $this->generateAlertDetails($category, $alertCount),
                            ]);
                        }
                    }
                }
            }
        }

        $totalAlerts = IncidentAlert::count();
        $this->command->info("Successfully created {$totalAlerts} incident alert records!");
        
        // Show summary by category
        $this->command->info("\nSummary by alert category:");
        foreach ($alertCategories as $category => $probability) {
            $count = IncidentAlert::where('alert_category', $category)->sum('alert_count');
            $label = IncidentAlert::getAlertCategories()[$category] ?? $category;
            $this->command->line("- {$label}: {$count} alerts");
        }
    }

    /**
     * Generate realistic alert details based on category
     */
    private function generateAlertDetails(string $category, int $count): array
    {
        $details = [];
        
        switch ($category) {
            case IncidentAlert::ALERT_SPEED_LIMIT:
                $details = [
                    'speed_detected' => rand(60, 120) . ' km/h',
                    'speed_limit' => rand(40, 80) . ' km/h',
                    'location' => 'Zone de travail #' . rand(1, 10),
                ];
                break;
                
            case IncidentAlert::ALERT_WORKING_ZONE:
                $details = [
                    'distance_from_zone' => rand(100, 2000) . ' mètres',
                    'zone_name' => 'Zone de travail #' . rand(1, 10),
                    'duration_outside' => rand(5, 60) . ' minutes',
                ];
                break;
                
            case IncidentAlert::ALERT_PARKING_ZONE:
                $details = [
                    'distance_from_zone' => rand(50, 500) . ' mètres',
                    'zone_name' => 'Zone de stationnement #' . rand(1, 5),
                    'duration_outside' => rand(10, 120) . ' minutes',
                ];
                break;
                
            case IncidentAlert::ALERT_AFTER_HOURS:
                $details = [
                    'work_end_time' => '18:00',
                    'detected_time' => rand(19, 23) . ':' . str_pad(rand(0, 59), 2, '0', STR_PAD_LEFT),
                    'duration' => rand(15, 180) . ' minutes',
                ];
                break;
                
            case IncidentAlert::ALERT_LATE_START:
                $details = [
                    'expected_start' => '08:00',
                    'actual_start' => rand(8, 10) . ':' . str_pad(rand(15, 59), 2, '0', STR_PAD_LEFT),
                    'delay_minutes' => rand(15, 120),
                ];
                break;
                
            case IncidentAlert::ALERT_ABSENT_DRIVER:
                $details = [
                    'expected_start' => '08:00',
                    'no_activity_detected' => true,
                    'scheduled_route' => 'Route #' . rand(1, 20),
                ];
                break;
        }
        
        $details['alert_count'] = $count;
        $details['generated_by'] = 'seeder';
        
        return $details;
    }
}
