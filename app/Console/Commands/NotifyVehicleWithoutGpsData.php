<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\CompanyAccount;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleGpsData;
use App\Models\Notification;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class NotifyVehicleWithoutGpsData extends Command
{
    protected $signature = 'notify:vehicle-without-gps-data';
    protected $description = 'Notify if a company vehicle has not sent GPS data recently (e.g., in the last hour).';

    public function handle()
    {
        $this->info('Starting vehicle without recent GPS data notification process...');

        $allCompanies = CompanyAccount::all();
        $oneHourAgo = Carbon::now()->subHour();
        // More configurable period could be introduced here if needed, e.g., 24 hours for "not equipped"
        // For now, sticking to 1 hour as implied by Python script's yesterday_time/today_time for GPS data check
        $relevantTimeThreshold = $oneHourAgo;

        foreach ($allCompanies as $company) {
            $this->info("Processing company: {$company->name} (ID: {$company->id})");

            $userProfiles = User::where('company_account_id', $company->id)->get()->map(function($user) {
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
                    'user_id' => $user->id,
                    'profile_id' => $user->profile_id,
                    'vehicles' => collect($vehicleIds)->unique()->all(),
                ];
            })->filter(function($profile) {
                return !empty($profile['profile_id']);
            });

            $adminUsers = User::where('company_account_id', $company->id)
                                ->where('is_super_user', true)
                                ->get();

            $allCompanyVehicleIds = Vehicle::where('company_account_id', $company->id)->pluck('id');

            if ($allCompanyVehicleIds->isEmpty()) {
                $this->line("No vehicles found for company ID: {$company->id}. Skipping.");
                continue;
            }

            // Vehicles that HAVE sent GPS data recently
            $vehicleIdsWithRecentGps = VehicleGpsData::whereIn('vehicle_id', $allCompanyVehicleIds)
                ->where('created_at', '>=', $relevantTimeThreshold)
                ->distinct()
                ->pluck('vehicle_id');

            // Vehicles that HAVE NOT sent GPS data recently
            $vehiclesWithoutRecentGpsIds = $allCompanyVehicleIds->diff($vehicleIdsWithRecentGps);

            if ($vehiclesWithoutRecentGpsIds->isEmpty()) {
                $this->line("All vehicles have sent GPS data recently for company ID: {$company->id}.");
                continue;
            }

            $this->info("Found " . $vehiclesWithoutRecentGpsIds->count() . " vehicles without recent GPS data for company ID: {$company->id}.");

            $vehiclesToAlertModels = Vehicle::whereIn('id', $vehiclesWithoutRecentGpsIds)->get();

            foreach ($vehiclesToAlertModels as $vehicle) {
                $message = sprintf(
                    "Alerte GPS: Le véhicule %s (%s) n'a pas envoyé de données GPS depuis au moins %s.",
                    $vehicle->name ?? 'N/A',
                    $vehicle->plate_number,
                    $relevantTimeThreshold->diffForHumans(null, true) // e.g., "1 hour"
                );

                // Check for duplicate notification for this vehicle (Alerte GPS)
                $existingNotification = Notification::where('company_account_id', $company->id)
                    ->where('body', $message)
                    ->where('recipient_id', (string)$vehicle->id) // Using vehicle_id as recipient_id
                    ->exists();

                if ($existingNotification) {
                    $this->line("Duplicate 'Alerte GPS' skipped for Vehicle ID: {$vehicle->id} ({$vehicle->plate_number})");
                    continue;
                }

                $this->info("Sending 'Alerte GPS' for Vehicle ID: {$vehicle->id} ({$vehicle->plate_number})");

                $notificationTitle = "Données GPS manquantes ou véhicule non communicant"; // Adjusted title
                $notificationCategory = "Alerte GPS";
                $notificationType = "alert";

                // Notify users whose profile is associated with this vehicle
                foreach ($userProfiles as $profile) {
                    if (in_array($vehicle->id, $profile['vehicles'])) {
                        NotificationService::sendNotification(
                            target: (string)$profile['profile_id'],
                            title: $notificationTitle,
                            body: $message,
                            company_account_id: $company->id,
                            recipient_id: (string)$vehicle->id, // Vehicle ID as the subject of alert
                            category: $notificationCategory,
                            notif_type: $notificationType
                        );
                        $this->line(" - Notified profile ID: {$profile['profile_id']} for vehicle ID: {$vehicle->id}");
                    }
                }

                // Notify admin users
                foreach ($adminUsers as $admin) {
                    NotificationService::sendNotification(
                        target: (string)$admin->id,
                        title: $notificationTitle,
                        body: $message,
                        company_account_id: $company->id,
                        recipient_id: (string)$vehicle->id, // Vehicle ID as the subject of alert
                        category: $notificationCategory,
                        notif_type: $notificationType
                    );
                    $this->line(" - Notified admin ID: {$admin->id} for vehicle ID: {$vehicle->id}");
                }

            }
            $this->info("Finished processing 'Alerte GPS' for company ID: {$company->id}.");
        }
        $this->info('Vehicle without recent GPS data notification process completed.');
        return 0;
    }
}
