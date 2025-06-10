<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\CompanyAccount;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleGpsData;
use App\Models\DriverAssignment;
use App\Models\Notification;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class NotifyVehicleWithoutDriver extends Command
{
    protected $signature = 'notify:vehicle-without-driver';
    protected $description = 'Notify if a vehicle is moving without a recent active driver assignment.';

    public function handle()
    {
        $this->info('Starting vehicle without driver notification process...');

        $allCompanies = CompanyAccount::all();
        $oneHourAgo = Carbon::now()->subHour();
        $now = Carbon::now();

        foreach ($allCompanies as $company) {
            $this->info("Processing company: {$company->name} (ID: {$company->id})");

            // Fetch users with profile and vehicle associations (similar to NotifySpeedLimit)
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
                    'user_id' => $user->id, // For direct user notification if needed
                    'profile_id' => $user->profile_id, // For targeting profile
                    'vehicles' => collect($vehicleIds)->unique()->all(),
                ];
            })->filter(function($profile) {
                return !empty($profile['profile_id']); // Ensure profile_id exists
            });

            $adminUsers = User::where('company_account_id', $company->id)
                                ->where('is_super_user', true) // Assuming 'is_super_user' flag
                                ->get();

            // Get IDs of vehicles belonging to the company
            $companyVehicleIds = Vehicle::where('company_account_id', $company->id)->pluck('id');

            if ($companyVehicleIds->isEmpty()) {
                $this->line("No vehicles found for company ID: {$company->id}. Skipping.");
                continue;
            }

            // 1. Vehicles that sent GPS data in the last hour
            $recentlyMovedVehicleIds = VehicleGpsData::whereIn('vehicle_id', $companyVehicleIds)
                ->whereBetween('created_at', [$oneHourAgo, $now])
                ->distinct()
                ->pluck('vehicle_id');

            if ($recentlyMovedVehicleIds->isEmpty()) {
                $this->line("No vehicles moved in the last hour for company ID: {$company->id}. Skipping.");
                continue;
            }

            // 2. Vehicles with an active driver assignment initiated in the last hour
            // Assuming 'assigned_to' is the timestamp of assignment creation/start
            $activelyAndRecentlyAssignedVehicleIds = DriverAssignment::whereIn('vehicle_id', $companyVehicleIds)
                ->where('status', 'active')
                ->whereBetween('assigned_to', [$oneHourAgo, $now]) // Or relevant date field for assignment period
                ->distinct()
                ->pluck('vehicle_id');

            // 3. Vehicles that moved but don't have a recent active assignment
            $vehiclesToAlertIds = $recentlyMovedVehicleIds->diff($activelyAndRecentlyAssignedVehicleIds);

            if ($vehiclesToAlertIds->isEmpty()) {
                $this->line("All recently moved vehicles have recent active assignments for company ID: {$company->id}.");
                continue;
            }

            $this->info("Found " . $vehiclesToAlertIds->count() . " vehicles moving without recent active assignment for company ID: {$company->id}.");

            $vehiclesToAlertModels = Vehicle::whereIn('id', $vehiclesToAlertIds)->get();

            foreach ($vehiclesToAlertModels as $vehicle) {
                $message = sprintf(
                    "Alerte: Le véhicule %s (%s) est en circulation et ne semble pas avoir de conducteur activement et récemment affecté.",
                    $vehicle->name ?? 'N/A', // Assuming vehicle has a 'name' attribute
                    $vehicle->plate_number
                );

                // Check for duplicate notification for this vehicle (alerte conducteur)
                $existingNotification = Notification::where('company_account_id', $company->id)
                    ->where('category', 'Alerte conducteur')
                    ->where('recipient_id', (string)$vehicle->id) // Using vehicle_id as recipient_id for this alert type
                    ->where('created_at', '>=', Carbon::now()->subHours(2)) // Check recent notifications
                    ->exists();

                if ($existingNotification) {
                    $this->line("Duplicate 'Alerte conducteur' skipped for Vehicle ID: {$vehicle->id} ({$vehicle->plate_number})");
                    continue;
                }

                $this->info("Sending 'Alerte conducteur' for Vehicle ID: {$vehicle->id} ({$vehicle->plate_number})");

                $notificationTitle = "Véhicule en circulation sans conducteur affecté";
                $notificationCategory = "Alerte conducteur";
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
            $this->info("Finished processing 'Alerte conducteur' for company ID: {$company->id}.");
        }
        $this->info('Vehicle without driver notification process completed.');
        return 0;
    }
}
