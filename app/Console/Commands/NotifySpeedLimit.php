<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\CompanyAccount;
use App\Models\CompanyAccountSettings;
use App\Models\User;
use App\Models\VehicleGpsData;
use App\Models\Notification; // Assuming this model exists for duplicate checks and logging
use App\Services\NotificationService; // Assuming this service exists
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Arr;

class NotifySpeedLimit extends Command
{
    protected $signature = 'notify:speed-limit';
    protected $description = 'Notify users and admins if vehicle speed exceeds company limits.';

    public function handle()
    {
        $this->info('Starting speed limit notification process...');

        $allCompanies = CompanyAccount::all();

        foreach ($allCompanies as $company) {
            $this->info("Processing company: {$company->name} (ID: {$company->id})");

            $companySettingsModel = CompanyAccountSettings::where('company_account_id', $company->id)->first();
            if (!$companySettingsModel || !isset($companySettingsModel->settings)) {
                $this->warn("Settings not found for company ID: {$company->id}. Skipping.");
                Log::warning('NotifySpeedLimit: Settings not found', ['company_id' => $company->id]);
                continue;
            }

            $settings = $companySettingsModel->settings;
            $speedLimitSetting = Arr::get($settings, 'speed_limit_setting');

            if (is_null($speedLimitSetting)) {
                $this->line("Speed limit setting not configured for company ID: {$company->id}. Skipping.");
                continue;
            }

            $speedLimit = null;
            if (is_array($speedLimitSetting) && Arr::has($speedLimitSetting, 'speed_limit')) {
                $speedLimit = (float) Arr::get($speedLimitSetting, 'speed_limit');
            } elseif (is_numeric($speedLimitSetting)) {
                $speedLimit = (float) $speedLimitSetting;
            }

            if (is_null($speedLimit) || $speedLimit <= 0) {
                $this->line("Invalid or zero speed limit for company ID: {$company->id}. Skipping.");
                Log::info('NotifySpeedLimit: Invalid speed limit', ['company_id' => $company->id, 'setting' => $speedLimitSetting]);
                continue;
            }
            $this->info("Company ID: {$company->id} - Speed limit set to: {$speedLimit} km/h");

            // Fetch users and admins for the company
            // Assuming User model has a 'vehicles' relationship (many-to-many)
            // And an 'is_admin' or 'is_super_user' flag, or a role check.
            // For simplicity, I'm fetching all users and checking vehicle association later.
            // You might want to optimize this based on your actual User-Vehicle relationship.
            $userProfiles = \App\Models\User::where('company_account_id', $company->id)->get()->map(function($user) {
                $vehicleIds = [];
                if ($user->profile && $user->profile->vehicles) {
                    $vehicles = $user->profile->vehicles;
                    // $vehicles may be a collection or an array
                    if (is_array($vehicles)) {
                        foreach ($vehicles as $v) {
                            // $v may be an object or id
                            if (is_object($v) && isset($v->id)) {
                                $vehicleIds[] = $v->id;
                            } else {
                                $vehicleIds[] = $v;
                            }
                        }
                    } elseif ($vehicles instanceof \Illuminate\Support\Collection) {
                        foreach ($vehicles as $v) {
                            if (is_object($v) && isset($v->id)) {
                                $vehicleIds[] = $v->id;
                            } else {
                                $vehicleIds[] = $v;
                            }
                        }
                    }
                }
                return [
                    'user' => $user,
                    'profile_id' => $user->profile_id,
                    'vehicles' => $vehicleIds,
                ];
            });           
            $adminUsers = User::where('company_account_id', $company->id)
                                ->where('is_super_user', true) // Assuming 'is_super_user' flag
                                ->get();

            $oneHourAgo = Carbon::now()->subHour();
            $now = Carbon::now();

            $speedingEvents = VehicleGpsData::with('vehicle') // Eager load vehicle details
                ->whereHas('vehicle', function ($query) use ($company) {
                    $query->where('company_account_id', $company->id);
                })
                ->where('speed', '>', $speedLimit)
                ->where('created_at', '>=', $oneHourAgo)
                ->where('created_at', '<=', $now)
                ->orderBy('created_at', 'desc') // Process most recent first
                ->get();

            if ($speedingEvents->isEmpty()) {
                $this->line("No speeding events found for company ID: {$company->id} in the last hour.");
                continue;
            }
            $this->info("Found " . $speedingEvents->count() . " speeding events for company ID: {$company->id}.");

            foreach ($speedingEvents as $event) {
                if (!$event->vehicle) {
                    Log::warning('NotifySpeedLimit: VehicleGpsData record missing vehicle relation', ['event_id' => $event->id]);
                    continue;
                }
                $userProfiles = $userProfiles->filter(function($profile) use ($event) {
                    return in_array($event->vehicle->id, $profile['vehicles']);
                });
                $message = sprintf(
                    "Alerte Vitesse: Le véhicule %s (%s) a dépassé la limite de vitesse de %.0f km/h. Vitesse enregistrée: %.0f km/h le %s.",
                    $event->vehicle->name ?? 'N/A', // Assuming vehicle has a 'name' attribute
                    $event->vehicle->plate_number,
                    $speedLimit,
                    $event->speed,
                    Carbon::parse($event->gps_time ?: $event->created_at)->format('d/m/Y H:i')
                );

                // Check for duplicate notification for this specific event
                $existingNotification = Notification::where('company_account_id', $company->id)
                    ->where('body', $message) // Body might be too specific if timestamp changes slightly
                    ->where('company_account_id', (string)$company->id) // Assuming Notification model has this field for VehicleGpsData ID
                    ->where('recipient_id', (string)$event->vehicle->id) // Link to the vehicle
                    ->exists();

                if ($existingNotification) {
                    $this->line("Duplicate notification skipped for event ID: {$event->id}, Vehicle: {$event->vehicle->plate_number}");
                    continue;
                }

                $this->info("Sending notification for event ID: {$event->id}, Vehicle: {$event->vehicle->plate_number}, Speed: {$event->speed} km/h");

                $notificationTitle = "Vitesse du véhicule dépassant la limite autorisée";
                $notificationCategory = "Alerte vitesse";
                $notificationType = "alert";

                // Notify users associated with the vehicle
                foreach ($userProfiles as $profile) {
                    // Check if user is associated with the vehicle.
                    // This depends on how your User-Vehicle relationship is set up.
                    // Option 1: Direct many-to-many on User model: $user->vehicles->contains($event->vehicle_id)
                    // Option 2: Through a Profile: $user->profile && $user->profile->vehicles->contains($event->vehicle_id)
                    // For this example, let's assume a direct relationship or a method on User model.
                        NotificationService::sendNotification(
                            target: $profile['profile_id'],
                            title: $notificationTitle,
                            body: $message,
                            company_account_id: $company->id,
                            recipient_id: (string)$event->vehicle->id, // Assuming you want to link to the vehicle
                            category: $notificationCategory,
                            notif_type: $notificationType,
                        );
                }

                // Notify admin users
                foreach ($adminUsers as $admin) {
                    NotificationService::sendNotification(
                        target: (string)$admin->id,
                        title: $notificationTitle,
                        body: $message,
                        company_account_id: $company->id,
                        recipient_id: (string)$event->vehicle->id, // Assuming you want to link to the vehicle
                        category: $notificationCategory,
                        notif_type: $notificationType,
                );
                    $this->line(" - Notified admin ID: {$admin->id}");
                }

            }
            $this->info("Finished processing speeding events for company ID: {$company->id}.");
        }
        $this->info('Speed limit notification process completed.');
        return 0;
    }
}
