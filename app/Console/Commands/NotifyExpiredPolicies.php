<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\CompanyAccount;
use App\Models\InsurancePolicy;
use App\Models\Notification;
use App\Models\User;
use App\Services\NotificationService;
use Carbon\Carbon;

class NotifyExpiredPolicies extends Command
{
    protected $signature = 'notify:expired-policies';
    protected $description = 'Check and notify about expiring insurance policies';

    public function handle()
    {
        $now = Carbon::now()->startOfDay();
        $this->info("Checking expiring insurance policies...");

        $companies = CompanyAccount::all();
        foreach ($companies as $company) {
            $adminUsers = User::where('is_super_user', true)
                ->where('company_account_id', $company->id)
                ->get();
            $this->info("admin users ids: " . $adminUsers->pluck('id')->implode(', '));
            $policies = InsurancePolicy::where('company_account_id', $company->id)
                ->whereDate('end_date', '<=', $now->copy()->addDays(90))
                ->get();

            // Notification intervals and messages
            $intervals = [
                90 => 'expire dans 3 mois',
                60 => 'expire dans 2 mois',
                30 => 'expire dans 1 mois',
                1 => 'expire dans 1 jour',
                0 => 'expire aujourd\'hui',
                -1 => 'expire très bientôt', // <7 days
            ];

            foreach ($policies as $policy) {
                $policyEndDate = $policy->end_date ? Carbon::parse($policy->end_date)->startOfDay() : null;
                if (!$policyEndDate) continue;
                $daysLeft = $policyEndDate->diffInDays($now, false) * -1; // days until expiry

                // Find related vehicle (assuming InsurancePolicyVehicle relation)
                $insVehicle = \App\Models\InsurancePolicyVehicle::where('insurance_policy_id', $policy->id)->first();
                $vehicle = $insVehicle ? \App\Models\Vehicle::find($insVehicle->vehicle_id) : null;
                $plate = $vehicle ? $vehicle->plate_number : '';

                // Find all users whose profile includes this vehicle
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
                })->filter(function($profile) use ($vehicle) {
                    return $vehicle && in_array($vehicle->id, $profile['vehicles']);
                });

                foreach ($intervals as $interval => $timeMsg) {
                    if (($interval >= 0 && $daysLeft == $interval) || ($interval == -1 && $daysLeft < 7 && $daysLeft >= 0)) {
                        $title = "Police d'assurance expirante";
                        $message = $plate
                            ? "La police Numéro {$policy->reference} pour le véhicule {$plate} {$timeMsg}"
                            : "La police Numéro {$policy->reference} {$timeMsg}";

                        // Avoid duplicate notification
                        if (!Notification::where('body', $message)
                            ->where('company_account_id', $company->id)
                            ->where('recipient_id', $policy->id)
                            ->exists()) {
                            // Notify all relevant users
                            foreach ($userProfiles as $profile) {
                                NotificationService::sendNotification(
                                    $profile['profile_id'],
                                    $title,
                                    $message,
                                    $company->id,
                                    $policy->id,
                                    'Assurance',
                                    'notification'
                                );
                            }
                            //66ab88233cbaa10c443b81ec
                            // Notify all admins
                            foreach ($adminUsers as $admin) {
                                NotificationService::sendNotification(
                                    $admin->id,
                                    $title,
                                    $message,
                                    $company->id,
                                    $policy->id,
                                    'Assurance',
                                    'notification'
                                );
                            }
                            $this->info("Sent expiration notification for policy: {$policy->reference}");
                        }
                        break;
                    }
                }
            }
        }
        $this->info("Completed checking expiring insurance policies.");
    }
}
