<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\CompanyAccount;
use App\Models\CompanyAccountSettings;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleGpsData;
use App\Models\WorkingZone;
use App\Models\DriverAssignment;
use App\Models\IncidentAlert;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Arr;

class NotifySpeedLimit extends Command
{
    protected $signature = 'notify:speed-limit';
    protected $description = 'Notify users and admins if vehicle speed exceeds working zone speed limits.';

    public function handle()
    {
        $this->info('Starting speed limit notification process...');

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
            
            // Check if speed limit alerts are enabled
            $speedLimitEnabled = Arr::get($settings, 'incident_parameters.speed_limit.enabled', false);
            if (!$speedLimitEnabled) {
                $this->info("Company ID: {$company->id} - Speed limit alerts disabled, skipping.");
                continue;
            }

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
                $this->processVehicleSpeedLimit($vehicle, $company);
            }
        }

        $this->info('Speed limit notification process completed.');
        return 0;
    }

    private function processVehicleSpeedLimit(Vehicle $vehicle, CompanyAccount $company)
    {
        // Find the working zone assigned to this vehicle
        $workingZone = WorkingZone::whereJsonContains('vehicle_ids', $vehicle->id)->first();
        
        if (!$workingZone) {
            Log::info("Vehicle ID: {$vehicle->id} ({$vehicle->plate_number}) - No working zone assigned, skipping.");
            return;
        }

        if (!$workingZone->speed_limit || $workingZone->speed_limit <= 0) {
            Log::info("Vehicle ID: {$vehicle->id} ({$vehicle->plate_number}) - Working zone has no speed limit set, skipping.");
            return;
        }

        // Get the latest GPS data for this vehicle
        $latestGpsData = VehicleGpsData::where('vehicle', $vehicle->id)
            ->orderBy('gps_time', 'desc')
            ->first();

        if (!$latestGpsData) {
            Log::info("Vehicle ID: {$vehicle->id} ({$vehicle->plate_number}) - No GPS data found, skipping.");
            return;
        }

        // Check if vehicle is currently in the working zone (simplified check - you may want to implement proper geofencing)
        $isInWorkingZone = $this->isVehicleInWorkingZone($latestGpsData, $workingZone);
        
        if (!$isInWorkingZone) {
            Log::info("Vehicle ID: {$vehicle->id} ({$vehicle->plate_number}) - Not currently in working zone, skipping.");
            return;
        }

        // Check if speed exceeds the working zone limit
        if ($latestGpsData->speed <= $workingZone->speed_limit) {
            // No speed violation
            return;
        }

        $this->info("Speed violation detected for vehicle {$vehicle->plate_number}: {$latestGpsData->speed} km/h > {$workingZone->speed_limit} km/h");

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

        // Record the incident alert
        $alertDetails = [
            'recorded_speed' => $latestGpsData->speed,
            'speed_limit' => $workingZone->speed_limit,
            'working_zone_name' => $workingZone->name,
            'gps_time' => $latestGpsData->gps_time,
            'location' => $latestGpsData->location,
        ];

        IncidentAlert::incrementAlert(
            $driver->id,
            $vehicle->id,
            $company->id,
            IncidentAlert::ALERT_SPEED_LIMIT,
            $alertDetails
        );

        // Send notifications
        $this->sendSpeedLimitNotifications($vehicle, $driver, $company, $latestGpsData, $workingZone);
    }

    private function isVehicleInWorkingZone(VehicleGpsData $gpsData, WorkingZone $workingZone): bool
    {
        // Validate GPS data
        if (empty($gpsData->latitude) || empty($gpsData->longitude) || 
            !is_numeric($gpsData->latitude) || !is_numeric($gpsData->longitude)) {
            Log::debug("Vehicle GPS data missing or invalid coordinates");
            return false;
        }

        // Validate working zone data
        if (empty($workingZone->latitude) || empty($workingZone->longitude) || empty($workingZone->radius) ||
            !is_numeric($workingZone->latitude) || !is_numeric($workingZone->longitude) || !is_numeric($workingZone->radius)) {
            Log::debug("Working zone missing or invalid geofence data (lat/lng/radius)");
            return false;
        }

        // Validate coordinate ranges
        if (abs($gpsData->latitude) > 90 || abs($gpsData->longitude) > 180 ||
            abs($workingZone->latitude) > 90 || abs($workingZone->longitude) > 180) {
            Log::debug("Invalid GPS coordinates out of valid range");
            return false;
        }

        // Calculate distance between vehicle position and zone center using Haversine formula
        $distance = $this->calculateDistance(
            (float)$gpsData->latitude,
            (float)$gpsData->longitude,
            (float)$workingZone->latitude,
            (float)$workingZone->longitude
        );

        // Check if vehicle is within the zone radius (convert radius to meters if needed)
        $radiusInMeters = (float)$workingZone->radius; // Assuming radius is already in meters
        $isInZone = $distance <= $radiusInMeters;

        Log::debug("Vehicle ({$gpsData->latitude}, {$gpsData->longitude}) distance from zone center ({$workingZone->latitude}, {$workingZone->longitude}): {$distance}m, Zone radius: {$radiusInMeters}m, In zone: " . ($isInZone ? 'Yes' : 'No'));

        return $isInZone;
    }

    /**
     * Calculate distance between two GPS coordinates using Haversine formula
     * Returns distance in meters
     */
    private function calculateDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000; // Earth's radius in meters

        // Convert degrees to radians
        $lat1Rad = deg2rad($lat1);
        $lng1Rad = deg2rad($lng1);
        $lat2Rad = deg2rad($lat2);
        $lng2Rad = deg2rad($lng2);

        // Calculate differences
        $deltaLat = $lat2Rad - $lat1Rad;
        $deltaLng = $lng2Rad - $lng1Rad;

        // Haversine formula
        $a = sin($deltaLat / 2) * sin($deltaLat / 2) +
             cos($lat1Rad) * cos($lat2Rad) *
             sin($deltaLng / 2) * sin($deltaLng / 2);
        
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        
        $distance = $earthRadius * $c;

        return $distance;
    }

    private function sendSpeedLimitNotifications(Vehicle $vehicle, $driver, CompanyAccount $company, VehicleGpsData $gpsData, WorkingZone $workingZone)
    {
        // Get users and admins for the company
        $users = User::where('company_account_id', $company->id)->get();
        $adminUsers = $users->where('is_super_user', true);

        // Filter users associated with this vehicle (you may need to adjust this based on your user-vehicle relationship)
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
        $message = sprintf(
            "Alerte Vitesse: Le véhicule %s (%s) conduit par %s a dépassé la limite de vitesse de %.0f km/h dans la zone '%s'. Vitesse enregistrée: %.0f km/h le %s.",
            $vehicle->name ?? 'N/A',
            $vehicle->plate_number,
            $driver->full_name,
            $workingZone->speed_limit,
            $workingZone->name,
            $gpsData->speed,
            Carbon::parse($gpsData->gps_time ?: $gpsData->created_at)->format('d/m/Y H:i')
        );

        // Check for duplicate notification to avoid spam
        $recentNotificationExists = \App\Models\Notification::where('company_account_id', $company->id)
            ->where('recipient_id', $vehicle->id)
            ->where('category', 'Alerte vitesse')
            ->where('created_at', '>=', Carbon::now()->subMinutes(30))
            ->exists();

        if ($recentNotificationExists) {
            $this->line("Duplicate notification skipped for vehicle: {$vehicle->plate_number} (recent notification exists)");
            return;
        }

        $this->info("Sending notification for vehicle: {$vehicle->plate_number}, Speed: {$gpsData->speed} km/h");

        $notificationTitle = "Vitesse du véhicule dépassant la limite autorisée";
        $notificationCategory = "Alerte vitesse";
        $notificationType = "alert";

        // Notify regular users
        foreach ($userProfiles as $user) {
            if (in_array($vehicle->id, $user['vehicles'])) {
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
