<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\CompanyAccount;
use App\Models\CompanyAccountSettings;
use App\Models\User;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\VehicleGpsData;
use App\Models\DriverAssignment;
use App\Models\IncidentAlert;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Arr;

class NotifyAbsentDrivers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notify:absent-drivers';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Notify users and admins about drivers who have not worked today or started late.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting absent drivers notification process...');

        $allCompanies = CompanyAccount::all();

        foreach ($allCompanies as $company) {
            $this->info("Processing company: {$company->name} (ID: {$company->id})");

            // Get company settings
            $companySettingsModel = CompanyAccountSettings::where('company_account_id', $company->id)->first();
            if (!$companySettingsModel || !isset($companySettingsModel->settings)) {
                $this->warn("Company ID: {$company->id} - No settings found, skipping.");
                continue;
            }

            $settings = $companySettingsModel->settings;
            
            // Check if absent driver alerts are enabled
            $absentDriverEnabled = Arr::get($settings, 'incident_parameters.absent_driver.enabled', false);
            if (!$absentDriverEnabled) {
                $this->info("Company ID: {$company->id} - Absent driver alerts disabled, skipping.");
                continue;
            }

            // Get working hours configuration
            $workingHours = Arr::get($settings, 'working_hours', []);
            $startTime = $workingHours['start_time'] ?? '08:00';
            $endTime = $workingHours['end_time'] ?? '17:00';

            $this->info("Company ID: {$company->id} - Working hours: {$startTime} to {$endTime}");

            // Get all drivers for this company
            $drivers = Driver::where('company_account_id', $company->id)->get();

            if ($drivers->isEmpty()) {
                $this->warn("Company ID: {$company->id} - No drivers found.");
                continue;
            }

            $this->info("Company ID: {$company->id} - Processing {$drivers->count()} drivers");

            foreach ($drivers as $driver) {
                $this->processDriverAttendance($driver, $company, $startTime, $endTime);
            }
        }

        $this->info('Absent drivers notification process completed.');
        return 0;
    }

    private function processDriverAttendance(Driver $driver, CompanyAccount $company, string $startTime, string $endTime)
    {
        $today = Carbon::today();
        
        // Check if driver has any assignment for today
        $todayAssignment = DriverAssignment::where('driver_id', $driver->id)
            ->where('assigned_from', '<=', $today)
            ->where(function ($query) use ($today) {
                $query->whereNull('assigned_to')
                    ->orWhere('assigned_to', '>=', $today);
            })
            ->with('vehicle')
            ->first();

        if (!$todayAssignment) {
            // Driver has no assignment for today - check if this should be flagged
            $this->checkAbsentDriver($driver, $company, null, $startTime, $endTime);
            return;
        }

        // Driver has assignment - check if they actually worked
        $this->checkDriverActivity($driver, $company, $todayAssignment, $startTime, $endTime);
    }

    private function checkAbsentDriver(Driver $driver, CompanyAccount $company, ?Vehicle $vehicle, string $startTime, string $endTime)
    {
        $currentTime = Carbon::now();
        $scheduledStartTime = Carbon::today()->setTimeFromTimeString($startTime);
        $graceTimeThreshold = $scheduledStartTime->copy()->addMinutes(5); // 5 minutes grace period

        // Only flag as absent if we're past the grace period
        if ($currentTime->lessThan($graceTimeThreshold)) {
            Log::debug("Driver ID: {$driver->id} ({$driver->full_name}) - Still within grace period for starting work.");
            return;
        }

        $this->info("Absent driver detected: {$driver->full_name} - No assignment for today");

        // Record the incident alert
        $alertDetails = [
            'violation_type' => 'absent_no_assignment',
            'date' => Carbon::today()->toDateString(),
            'scheduled_start_time' => $startTime,
            'scheduled_end_time' => $endTime,
            'current_time' => $currentTime->format('H:i'),
            'grace_period_end' => $graceTimeThreshold->format('H:i'),
        ];

        IncidentAlert::incrementAlert(
            $driver->id,
            $vehicle ? $vehicle->id : 'no-vehicle',
            $company->id,
            IncidentAlert::ALERT_ABSENT_DRIVER,
            $alertDetails
        );

        // Send notifications
        $this->sendAbsentDriverNotifications($driver, $company, $vehicle, 'absent_no_assignment', $startTime);
    }

    private function checkDriverActivity(Driver $driver, CompanyAccount $company, DriverAssignment $assignment, string $startTime, string $endTime)
    {
        $today = Carbon::today();
        $vehicle = $assignment->vehicle;

        if (!$vehicle) {
            Log::warning("Driver ID: {$driver->id} ({$driver->full_name}) - Assignment has no vehicle.");
            return;
        }

        // Check if vehicle has any GPS activity today
        $todayGpsData = VehicleGpsData::where('vehicle', $vehicle->id)
            ->whereDate('gps_time', $today)
            ->orderBy('gps_time', 'asc')
            ->get();

        if ($todayGpsData->isEmpty()) {
            // No GPS activity today - driver might be absent
            $this->checkAbsentDriverWithVehicle($driver, $company, $vehicle, $startTime, $endTime);
            return;
        }

        // Check if driver started working late
        $firstGpsData = $todayGpsData->first();
        $actualStartTime = Carbon::parse($firstGpsData->gps_time);
        $scheduledStartTime = Carbon::today()->setTimeFromTimeString($startTime);
        $toleranceMinutes = 30; // 30 minutes tolerance

        if ($actualStartTime->greaterThan($scheduledStartTime->copy()->addMinutes($toleranceMinutes))) {
            $this->info("Late start detected for driver {$driver->full_name}: Started at {$actualStartTime->format('H:i')}, scheduled for {$startTime}");

            // Record the incident alert
            $alertDetails = [
                'violation_type' => 'late_start_with_activity',
                'actual_start_time' => $actualStartTime->format('H:i'),
                'scheduled_start_time' => $startTime,
                'minutes_late' => $actualStartTime->diffInMinutes($scheduledStartTime),
                'assignment_date' => $today->toDateString(),
                'vehicle_position' => [
                    'latitude' => $firstGpsData->latitude,
                    'longitude' => $firstGpsData->longitude
                ],
                'location' => $firstGpsData->location,
            ];

            IncidentAlert::incrementAlert(
                $driver->id,
                $vehicle->id,
                $company->id,
                IncidentAlert::ALERT_LATE_START,
                $alertDetails
            );

            // Send notifications
            $this->sendAbsentDriverNotifications($driver, $company, $vehicle, 'late_start_with_activity', $startTime, $actualStartTime->format('H:i'));
        }
    }

    private function checkAbsentDriverWithVehicle(Driver $driver, CompanyAccount $company, Vehicle $vehicle, string $startTime, string $endTime)
    {
        $currentTime = Carbon::now();
        $scheduledStartTime = Carbon::today()->setTimeFromTimeString($startTime);
        $graceTimeThreshold = $scheduledStartTime->copy()->addHours(2); // 2 hours grace period

        // Only flag as absent if we're past the grace period
        if ($currentTime->lessThan($graceTimeThreshold)) {
            Log::debug("Driver ID: {$driver->id} ({$driver->full_name}) - Still within grace period for starting work.");
            return;
        }

        $this->info("Absent driver detected: {$driver->full_name} - Assigned to vehicle {$vehicle->plate_number} but no activity today");

        // Record the incident alert
        $alertDetails = [
            'violation_type' => 'absent_with_assignment',
            'date' => Carbon::today()->toDateString(),
            'scheduled_start_time' => $startTime,
            'scheduled_end_time' => $endTime,
            'current_time' => $currentTime->format('H:i'),
            'grace_period_end' => $graceTimeThreshold->format('H:i'),
            'assigned_vehicle' => [
                'id' => $vehicle->id,
                'plate_number' => $vehicle->plate_number,
                'name' => $vehicle->name,
            ],
        ];

        IncidentAlert::incrementAlert(
            $driver->id,
            $vehicle->id,
            $company->id,
            IncidentAlert::ALERT_ABSENT_DRIVER,
            $alertDetails
        );

        // Send notifications
        $this->sendAbsentDriverNotifications($driver, $company, $vehicle, 'absent_with_assignment', $startTime);
    }

    private function sendAbsentDriverNotifications(Driver $driver, CompanyAccount $company, ?Vehicle $vehicle, string $violationType, string $scheduledTime, ?string $actualTime = null)
    {
        // Get users and admins for the company
        $users = User::where('company_account_id', $company->id)->get();
        $adminUsers = $users->where('is_super_user', true);

        // Filter users associated with this vehicle/driver
        $userProfiles = $users->map(function($user) {
                $vehicleIds = [];
                if ($user->profile && $user->profile->vehicles) {
                    $vehicles = $user->profile->vehicles;
                    if (is_array($vehicles)) {
                        foreach ($vehicles as $v) {
                            $vehicleIds[] = is_object($v) && isset($v->id) ? $v->id : $v;
                        }
                    } elseif ($vehicles instanceof \Illuminate\Support\Collection) {
                        foreach ($vehicles as $v) {
                            $vehicleIds[] = is_object($v) && isset($v->id) ? $v->id : $v;
                        }
                    }
                }
                return [
                    'user_id' => $user->id, // For direct user notification if needed
                    'profile_id' => $user->profile_id, // For targeting profile
                    'vehicles' => collect($vehicleIds)->unique()->all(),
                ];
            })->filter(function($profile) {
                return !empty($profile['profile_id']); // Ensure profile_id exists
            });
        // Prepare message based on violation type
        switch ($violationType) {
            case 'absent_no_assignment':
                $message = sprintf(
                    "Alerte Absence: Le conducteur %s n'a pas d'affectation de véhicule pour aujourd'hui. Heure de début prévue: %s le %s.",
                    $driver->full_name,
                    $scheduledTime,
                    Carbon::now()->format('d/m/Y')
                );
                $notificationTitle = "Conducteur sans affectation";
                break;
            
            case 'absent_with_assignment':
                $message = sprintf(
                    "Alerte Absence: Le conducteur %s est affecté au véhicule %s (%s) mais n'a pas commencé à travailler. Heure de début prévue: %s le %s.",
                    $driver->full_name,
                    $vehicle ? $vehicle->name ?? 'N/A' : 'N/A',
                    $vehicle ? $vehicle->plate_number : 'N/A',
                    $scheduledTime,
                    Carbon::now()->format('d/m/Y')
                );
                $notificationTitle = "Conducteur absent";
                break;
            
            case 'late_start_with_activity':
                $message = sprintf(
                    "Alerte Retard: Le conducteur %s a commencé en retard avec le véhicule %s (%s). Heure de début: %s, Début prévu: %s le %s.",
                    $driver->full_name,
                    $vehicle ? $vehicle->name ?? 'N/A' : 'N/A',
                    $vehicle ? $vehicle->plate_number : 'N/A',
                    $actualTime,
                    $scheduledTime,
                    Carbon::now()->format('d/m/Y')
                );
                $notificationTitle = "Début de travail en retard";
                break;
                
            default:
                return;
        }

        // Check for duplicate notification to avoid spam
        $recentNotificationExists = \App\Models\Notification::where('company_account_id', $company->id)
            ->where('recipient_id', $driver->id)
            ->where('category', 'Alerte absence conducteur')
            ->where('created_at', '>=', Carbon::now()->subHours(6)) // 6 hours to avoid spam for absent drivers
            ->exists();

        if ($recentNotificationExists) {
            $this->line("Duplicate notification skipped for driver: {$driver->full_name} (recent notification exists)");
            return;
        }

        $this->info("Sending notification for driver: {$driver->full_name}, Violation: {$violationType}");

        $notificationCategory = "Alerte absence conducteur";
        $notificationType = "alert";

        // Notify regular users
        foreach ($userProfiles as $user) {
            if(in_array($vehicle->id, $user['vehicles'])) {
                // Only notify users who are associated with the vehicle
                try {
                    NotificationService::sendNotification(
                        target: (string)$user['profile_id'],
                        title: $notificationTitle,
                        body: $message,
                        company_account_id: $company->id,
                        recipient_id: (string)$vehicle->id,
                        category: $notificationCategory,
                        notif_type: $notificationType,
                    );
                    $this->line(" - Notified user ID: {$user['user_id']}");
                } catch (\Exception $e) {
                    Log::error("Failed to send notification to user {$user['user_id']}: " . $e->getMessage());
                }
            } 
        }

        // Notify admin users
        foreach ($adminUsers as $admin) {
            try {
                NotificationService::sendNotification(
                    target: (string)$admin->id,
                    title: $notificationTitle,
                    body: $message,
                    company_account_id: $company->id,
                    recipient_id: (string)$driver->id,
                    category: $notificationCategory,
                    notif_type: $notificationType,
                );
                $this->line(" - Notified admin ID: {$admin->id}");
            } catch (\Exception $e) {
                Log::error("Failed to send notification to admin {$admin->id}: " . $e->getMessage());
            }
        }
    }
}
