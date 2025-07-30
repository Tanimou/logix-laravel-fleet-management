<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\CompanyAccount;
use App\Models\CompanyAccountSettings;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleGpsData;
use App\Models\DriverAssignment;
use App\Models\IncidentAlert;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Arr;

class NotifyWorkingHoursViolations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notify:working-hours-violations';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Notify users and admins when drivers are working outside scheduled working hours.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting working hours violations notification process...');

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
            
            // Check if working hours violations alerts are enabled
            $workingHoursEnabled = Arr::get($settings, 'incident_parameters.working_hours_violation.enabled', false);
            if (!$workingHoursEnabled) {
                $this->info("Company ID: {$company->id} - Working hours violations alerts disabled, skipping.");
                continue;
            }

            // Get working hours configuration
            $workingHours = Arr::get($settings, 'working_hours', []);
            $startTime = $workingHours['start_time'] ?? null;
            $endTime = $workingHours['end_time'] ?? null;

            if (!$startTime || !$endTime) {
                $this->warn("Company ID: {$company->id} - Working hours not configured, skipping.");
                continue;
            }

            $this->info("Company ID: {$company->id} - Working hours: {$startTime} to {$endTime}");

            // Get vehicles for this company with the specific vehicle category
            $vehicles = Vehicle::with(['vehicleBrand', 'vehicleModel'])
                ->where('company_account_id', $company->id)
                ->where('vehicle_category', $company->company->vehicle_category)
                ->get();

            if ($vehicles->isEmpty()) {
                $this->warn("Company ID: {$company->id} - No vehicles found for category: {$company->company->vehicle_category}");
                continue;
            }

            $this->info("Company ID: {$company->id} - Processing {$vehicles->count()} vehicles");

            foreach ($vehicles as $vehicle) {
                $this->processVehicleWorkingHours($vehicle, $company, $startTime, $endTime);
            }
        }

        $this->info('Working hours violations notification process completed.');
        return 0;
    }

    private function processVehicleWorkingHours(Vehicle $vehicle, CompanyAccount $company, string $startTime, string $endTime)
    {
        // Get the latest GPS data for this vehicle
        $latestGpsData = VehicleGpsData::where('vehicle', $vehicle->id)
            ->orderBy('gps_time', 'desc')
            ->first();

        if (!$latestGpsData) {
            Log::info("Vehicle ID: {$vehicle->id} ({$vehicle->plate_number}) - No GPS data found, skipping.");
            return;
        }

        // Check if GPS data is recent (within last 30 minutes) to ensure vehicle is currently active
        $gpsTime = Carbon::parse($latestGpsData->gps_time ?: $latestGpsData->created_at);
        $now = Carbon::now();
        
        if ($gpsTime->diffInMinutes($now) > 30) {
            Log::debug("Vehicle ID: {$vehicle->id} ({$vehicle->plate_number}) - GPS data too old, vehicle not currently active.");
            return;
        }

        // Check if vehicle is currently moving (speed > 0) to confirm it's being driven
        if (!$latestGpsData->speed || $latestGpsData->speed <= 0) {
            Log::debug("Vehicle ID: {$vehicle->id} ({$vehicle->plate_number}) - Vehicle not moving, skipping.");
            return;
        }

        // Find the driver assigned to this vehicle for today
        $today = Carbon::today();
        $driverAssignment = DriverAssignment::where('vehicle_id', $vehicle->id)
            ->where('assigned_from', '<=', $today)
            ->where(function ($query) use ($today) {
                $query->whereNull('assigned_to')
                    ->orWhere('assigned_to', '>=', $today);
            })
            ->with('driver')
            ->first();

        if (!$driverAssignment || !$driverAssignment->driver) {
            Log::warning("Vehicle ID: {$vehicle->id} ({$vehicle->plate_number}) - No driver assigned for today, skipping notification.");
            return;
        }

        $driver = $driverAssignment->driver;

        // Check for working hours violations
        $this->checkAfterHoursViolation($vehicle, $driver, $company, $latestGpsData, $endTime);
        $this->checkLateStartViolation($vehicle, $driver, $company, $driverAssignment, $startTime);
    }

    private function checkAfterHoursViolation(Vehicle $vehicle, $driver, CompanyAccount $company, VehicleGpsData $gpsData, string $endTime)
    {
        $currentTime = Carbon::now()->format('H:i');
        $endTimeCarbon = Carbon::createFromFormat('H:i', $endTime);
        $currentTimeCarbon = Carbon::createFromFormat('H:i', $currentTime);

        // Check if current time is after working end time
        if ($currentTimeCarbon->lessThanOrEqualTo($endTimeCarbon)) {
            // Within working hours - no violation
            return;
        }

        $this->info("After-hours violation detected for vehicle {$vehicle->plate_number}: Current time {$currentTime} is after end time {$endTime}");

        // Record the incident alert
        $alertDetails = [
            'violation_type' => 'after_hours',
            'current_time' => $currentTime,
            'scheduled_end_time' => $endTime,
            'vehicle_position' => [
                'latitude' => $gpsData->latitude,
                'longitude' => $gpsData->longitude
            ],
            'vehicle_speed' => $gpsData->speed,
            'gps_time' => $gpsData->gps_time,
            'location' => $gpsData->location,
        ];

        IncidentAlert::incrementAlert(
            $driver->id,
            $vehicle->id,
            $company->id,
            IncidentAlert::ALERT_AFTER_HOURS,
            $alertDetails
        );

        // Send notifications
        $this->sendWorkingHoursViolationNotifications($vehicle, $driver, $company, $gpsData, 'after_hours', $currentTime, $endTime);
    }

    private function checkLateStartViolation(Vehicle $vehicle, $driver, CompanyAccount $company, DriverAssignment $driverAssignment, string $startTime)
    {
        // Check if driver started work late today
        $today = Carbon::today();
        $assignedFrom = Carbon::parse($driverAssignment->assigned_from);
        
        // Only check for late start if assignment started today
        if (!$assignedFrom->isSameDay($today)) {
            return;
        }

        $startTimeCarbon = Carbon::createFromFormat('H:i', $startTime);
        $actualStartTime = $assignedFrom->format('H:i');
        $actualStartTimeCarbon = Carbon::createFromFormat('H:i', $actualStartTime);

        // Check if driver started after scheduled start time (with 15 minutes tolerance)
        $toleranceMinutes = 15;
        $scheduledStartWithTolerance = $startTimeCarbon->copy()->addMinutes($toleranceMinutes);

        if ($actualStartTimeCarbon->lessThanOrEqualTo($scheduledStartWithTolerance)) {
            // Started on time or within tolerance - no violation
            return;
        }

        $this->info("Late start violation detected for vehicle {$vehicle->plate_number}: Started at {$actualStartTime}, scheduled for {$startTime}");

        // Get the latest GPS data for location context
        $latestGpsData = VehicleGpsData::where('vehicle', $vehicle->id)
            ->orderBy('gps_time', 'desc')
            ->first();

        // Record the incident alert
        $alertDetails = [
            'violation_type' => 'late_start',
            'actual_start_time' => $actualStartTime,
            'scheduled_start_time' => $startTime,
            'minutes_late' => $actualStartTimeCarbon->diffInMinutes($startTimeCarbon),
            'assignment_date' => $assignedFrom->toDateString(),
            'vehicle_position' => $latestGpsData ? [
                'latitude' => $latestGpsData->latitude,
                'longitude' => $latestGpsData->longitude
            ] : null,
            'location' => $latestGpsData ? $latestGpsData->location : null,
        ];

        IncidentAlert::incrementAlert(
            $driver->id,
            $vehicle->id,
            $company->id,
            IncidentAlert::ALERT_LATE_START,
            $alertDetails
        );

        // Send notifications
        $this->sendWorkingHoursViolationNotifications($vehicle, $driver, $company, $latestGpsData, 'late_start', $actualStartTime, $startTime);
    }

    private function sendWorkingHoursViolationNotifications(Vehicle $vehicle, $driver, CompanyAccount $company, ?VehicleGpsData $gpsData, string $violationType, string $actualTime, string $scheduledTime)
    {
        // Get users and admins for the company
        $users = User::where('company_account_id', $company->id)->get();
        $adminUsers = $users->where('is_super_user', true);
        $regularUsers = $users->where('is_super_user', false);

        // Filter users associated with this vehicle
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
        if ($violationType === 'after_hours') {
            $message = sprintf(
                "Alerte Horaires de Travail: Le véhicule %s (%s) conduit par %s est en activité après les heures de travail. Heure actuelle: %s, Fin prévue: %s le %s.",
                $vehicle->name ?? 'N/A',
                $vehicle->plate_number,
                $driver->full_name,
                $actualTime,
                $scheduledTime,
                Carbon::now()->format('d/m/Y H:i')
            );
            $notificationTitle = "Activité après les heures de travail";
            $notificationCategory = "Alerte horaires de travail";
        } else { // late_start
            $message = sprintf(
                "Alerte Horaires de Travail: Le conducteur %s a commencé en retard avec le véhicule %s (%s). Heure de début: %s, Début prévu: %s le %s.",
                $driver->full_name,
                $vehicle->name ?? 'N/A',
                $vehicle->plate_number,
                $actualTime,
                $scheduledTime,
                Carbon::now()->format('d/m/Y')
            );
            $notificationTitle = "Début de travail en retard";
            $notificationCategory = "Alerte horaires de travail";
        }

        // Check for duplicate notification to avoid spam
        $recentNotificationExists = \App\Models\Notification::where('company_account_id', $company->id)
            ->where('recipient_id', $vehicle->id)
            ->where('category', $notificationCategory)
            ->where('created_at', '>=', Carbon::now()->subMinutes(30))
            ->exists();

        if ($recentNotificationExists) {
            $this->line("Duplicate notification skipped for vehicle: {$vehicle->plate_number} (recent notification exists)");
            return;
        }

        $this->info("Sending notification for vehicle: {$vehicle->plate_number}, Violation: {$violationType}");

        $notificationType = "alert";

        // Notify regular users
        foreach ($userProfiles as $user) {
            if(in_array($vehicle->id, $user['vehicles'])) {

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
                    recipient_id: (string)$vehicle->id,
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
