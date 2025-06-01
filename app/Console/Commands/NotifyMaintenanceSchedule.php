<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\CompanyAccount;
use App\Models\VehicleMaintenance;
use App\Models\Notification;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\NotificationService;
use Carbon\Carbon;

class NotifyMaintenanceSchedule extends Command
{
    protected $signature = 'notify:maintenance';
    protected $description = 'Check and notify about upcoming vehicle maintenances';

    public function handle()
    {
        $now = Carbon::now()->startOfDay();
        $this->info("Checking upcoming vehicle maintenances...");

        $companies = CompanyAccount::all();
        foreach ($companies as $company) {
            $adminUsers = User::where('is_super_user', true)
                ->where('company_account_id', $company->id)
                ->get();

            $maintenances = VehicleMaintenance::whereIn('status', ['En attente', 'scheduled'])
                ->whereIn('vehicle_id', Vehicle::where('company_account_id', $company->id)->pluck('id'))
                ->get();

            $intervals = [30 => '1 mois', 7 => '1 semaine', 1 => 'demain'];

            // --- Notify upcoming maintenances ---
            foreach ($maintenances as $maintenance) {
                $maintenanceDate = $maintenance->maintenance_start_date ?? $maintenance->maintenance_start_date_probable;
                if (!$maintenanceDate) continue;
                $maintenanceDate = Carbon::parse($maintenanceDate)->startOfDay();
                $daysLeft = $maintenanceDate->diffInDays($now, false) * -1;

                $vehicle = Vehicle::find($maintenance->vehicle_id);
                $plate = $vehicle ? $vehicle->plate_number : '';

                // Find all users whose profile includes this vehicle
                $userProfiles = User::where('company_account_id', $company->id)->get()->map(function($user) use ($vehicle) {
                    $vehicleIds = [];
                    if ($user->profile && $user->profile->vehicles) {
                        $vehicles = $user->profile->vehicles;
                        if (is_array($vehicles)) {
                            foreach ($vehicles as $v) {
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
                })->filter(function($profile) use ($vehicle) {
                    return $vehicle && in_array($vehicle->id, $profile['vehicles']);
                });

                foreach ($intervals as $interval => $timeMsg) {
                    if ($daysLeft == $interval) {
                        $title = "Maintenance à venir";
                        $message = $plate
                            ? "La maintenance pour le véhicule {$plate} est prévue dans {$timeMsg}"
                            : "Maintenance à venir dans {$timeMsg}";

                        if (!Notification::where('body', $message)
                            ->where('company_account_id', $company->id)
                            ->where('recipient_id', $maintenance->id)
                            ->exists()) {
                            // Notify all relevant users
                            foreach ($userProfiles as $profile) {
                                NotificationService::sendNotification(
                                    $profile['profile_id'],
                                    $title,
                                    $message,
                                    $company->id,
                                    $maintenance->id,
                                    'Maintenance des véhicules',
                                    'reminder'
                                );
                            }
                            // Notify all admins
                            foreach ($adminUsers as $admin) {
                                NotificationService::sendNotification(
                                    $admin->id,
                                    $title,
                                    $message,
                                    $company->id,
                                    $maintenance->id,
                                    'Maintenance des véhicules',
                                    'reminder'
                                );
                            }
                            $this->info("Sent maintenance notification for vehicle: {$plate}");
                        }
                        break;
                    }
                }
            }

            // --- Notify finished maintenances ---
            $finishedMaintenances = VehicleMaintenance::where('status', 'Terminé')
                ->whereIn('vehicle_id', Vehicle::where('company_account_id', $company->id)->pluck('id'))
                ->get();

            foreach ($finishedMaintenances as $maintenance) {
                $vehicle = Vehicle::find($maintenance->vehicle_id);
                $plate = $vehicle ? $vehicle->plate_number : '';
                $message = $plate
                    ? "La maintenance pour le véhicule {$plate} a été terminée"
                    : "Maintenance terminée";

                if (!Notification::where('body', $message)
                    ->where('company_account_id', $company->id)
                    ->where('recipient_id', $maintenance->id)
                    ->exists()) {
                    // Find all users whose profile includes this vehicle
                    $userProfiles = User::where('company_account_id', $company->id)->get()->map(function($user) use ($vehicle) {
                        $vehicleIds = [];
                        if ($user->profile && $user->profile->vehicles) {
                            $vehicles = $user->profile->vehicles;
                            if (is_array($vehicles)) {
                                foreach ($vehicles as $v) {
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
                    })->filter(function($profile) use ($vehicle) {
                        return $vehicle && in_array($vehicle->id, $profile['vehicles']);
                    });

                    // Notify all relevant users
                    foreach ($userProfiles as $profile) {
                        NotificationService::sendNotification(
                            $profile['profile_id'],
                            'Maintenance terminée',
                            $message,
                            $company->id,
                            $maintenance->id,
                            'Maintenance des véhicules',
                            'warning'
                        );
                    }
                    // Notify all admins
                    foreach ($adminUsers as $admin) {
                        NotificationService::sendNotification(
                            $admin->id,
                            'Maintenance terminée',
                            $message,
                            $company->id,
                            $maintenance->id,
                            'Maintenance des véhicules',
                            'reminder'
                        );
                    }
                    $this->info("Sent finished maintenance notification for vehicle: {$plate}");
                }
            }
        }
        $this->info("Completed checking upcoming vehicle maintenances.");
    }
}
