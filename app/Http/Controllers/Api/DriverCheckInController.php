<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\DriverAssignment;
use App\Models\Fleet;
use App\Models\CompanyAccountSettings;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Services\NotificationService;
class DriverCheckInController extends Controller
{
    public function checkIn(Request $request)
    {
        try {
            $data = $request->all();
            $driver = Auth::user();
            $vehicule_lat = $data['lat'] ?? null;
            $vehicule_long = $data['long'] ?? null;
            $vehicle_id = $data['vehicle_id'] ?? null;
            $check_date = Carbon::now('UTC');

            $vehicle = Vehicle::find($vehicle_id);
            $driver = Driver::find($driver->id);
            Log::info('Driver Check-In Attempt', [
                'driver_id' => $driver->id,
                'vehicle_id' => $vehicle_id,
                'lat' => $vehicule_lat,
                'long' => $vehicule_long,
                'check_date' => $check_date->toIso8601String(),
            ]);
            if (!$driver) {
                return response()->json(['message' => 'Chauffeur non trouvé', 'status' => 'error'], 404);
            }
            if (!$vehicle) {
                return response()->json(['message' => 'Véhicule non trouvé', 'status' => 'error'], 404);
            }
            if (!$vehicle->is_active) {
                return response()->json(['message' => 'Ce véhicule a été désactivé, vous ne pouvez pas l\"utiliser', 'status' => 'error'], 403);
            }
            if (!$driver->is_active) {
                return response()->json(['message' => 'Votre compte est désactivé', 'status' => 'error'], 401);
            }
            if ($driver->company_account_id !== $vehicle->company_account_id) {
                return response()->json(['message' => 'Le chauffeur et le véhicule ne sont pas de la meme companie', 'status' => 'error'], 403);
            }
            $active_fleet_contracts = Fleet::where('company_account_id', $driver->company_account_id)
                ->whereJsonContains('vehicle_ids', $vehicle_id)
                ->get();
            if ($active_fleet_contracts->isEmpty()) {
                return response()->json(['message' => 'Véhicule non contractuel', 'status' => 'error'], 403);
            }
            $is_valid = false;
            foreach ($active_fleet_contracts as $contract) {
                if ($contract->vehicle_contract_id) {
                    $vehicleContract = \App\Models\VehicleContract::find($contract->vehicle_contract_id);
                    if ($vehicleContract && in_array($vehicleContract->status, ['active', 'expired'])) {
                        $is_valid = true;
                        break;
                    }
                }
            }
            if (!$is_valid) {
                return response()->json(['message' => 'Le contrat de ce véhicule est inactif ou en brouillon', 'status' => 'error'], 403);
            }
            $check_assignment_driver = DriverAssignment::where('driver_id', $driver->id)
                ->whereNull('assigned_to')
                ->where('status', 'active')
                ->first();
            if ($check_assignment_driver) {
                if ($check_assignment_driver->vehicle_id == $vehicle->id) {
                    return response()->json(['message' => 'Vous avez déja pris ce véhicule', 'status' => 'error'], 400);
                } else {
                    return response()->json(['message' => 'Vous avez déja pris un véhicule', 'status' => 'error'], 400);
                }
            }
            $check_assignment_vehicle = DriverAssignment::where('vehicle_id', $vehicle_id)
                ->whereNull('assigned_to')
                ->where('status', 'active')
                ->first();
            if ($check_assignment_vehicle) {
                return response()->json(['message' => 'Le véhicule a été déja pris par un autre conducteur', 'status' => 'error'], 400);
            }
            $company_settings = CompanyAccountSettings::where('company_account_id', $vehicle->company_account_id)->first();
            if ($company_settings && $company_settings->settings) {
                $remainder_settings = $company_settings->settings['driver_remainder_max'] ?? [];
                $driver_remainder_max = $remainder_settings['remainder_max'] ?? 0;
                $have_to_block_motor = $remainder_settings['block_motor'] ?? false;
                $unpaidResult = $this->handleUnpaidPayments($driver, $vehicle, $driver_remainder_max, $have_to_block_motor, $company_settings);
                if ($unpaidResult !== null) {
                    return $unpaidResult;
                }
            }
    

    


            $location = $vehicule_lat . ',' . $vehicule_long;
            $check = DriverAssignment::create([
                'driver_id' => $driver->id,
                'vehicle_id' => $vehicle_id,
                'assigned_from' => $check_date,
                'assigned_to' => null,
                'status' => 'active',
                'check_in_location' => $location,
                'check_out_location' => null,
                'created_at' => $check_date,
            ]);
            $vehicle->status = 'En service';
            $vehicle->save();
            return response()->json([
                'message' => 'Check in successful',
                'check_in' => $check,
                'status' => 'success',
            ], 200);
        } catch (\Exception $e) {
            Log::error('Check-in error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['error' => 'An error occurred during check-in'], 500);
        }
    }

    /**
     * Send notifications to relevant supervisors and admins.
     */
    private function sendPaymentNotifications($driver, $total_left_amount, $vehicle)
    {
        $message = "Le chauffeur {$driver->full_name} ayant une dette total de {$total_left_amount} FCFA a pris fonction sur le véhicule immatriculé {$vehicle->plate_number}.";

        // Notify supervisors
        $supervisors = \App\Models\User::where('is_super_user', false)
            ->where('company_account_id', $driver->company_account_id)
            ->get();
        foreach ($supervisors as $supervisor) {
            $profile = $supervisor->profile;
            if ($profile && is_array($profile->permissions)) {
                foreach ($profile->permissions as $perm) {
                    if (isset($perm['module_code']) && in_array($perm['module_code'], ['gestion_conducteur', 'suivi_vehicles'])) {
                        $assignedDrivers = is_array($supervisor->assigned_drivers) ? $supervisor->assigned_drivers : [];
                        if (in_array($driver->id, $assignedDrivers)) {
                            NotificationService::sendNotification(
                                $supervisor->id,
                                'Alerte de Paiement en Attente',
                                $message,
                                'Paiement',
                                'warning'
                            );
                        }
                    }
                }
            }
        }

        // Notify admins
        $admins = \App\Models\User::where('is_super_user', true)
            ->where('company_account_id', $driver->company_account_id)
            ->get();
        foreach ($admins as $admin) {
            NotificationService::sendNotification(
                $admin->id,
                'Alerte de Paiement en Attente',
                $message,
                'Paiement',
                'warning'
            );
        }
    }

    /**
     * Handle unpaid payment validation and vehicle blocking.
     * Returns a response if blocking/unblocking is required, otherwise null.
     */
    private function handleUnpaidPayments($driver, $vehicle, $driver_remainder_max, $have_to_block_motor, $company_settings)
    {
        // Get unpaid payments
        $unpaid_payments = \App\Models\Remainder::where('driver_id', $driver->id)
            ->where('company_account_id', $driver->company_account_id)
            ->where('status', 'unpaid')
            ->get();

        $total_left_amount = $unpaid_payments->sum(function($payment) {
            return $payment->amount ?? 0;
        });

        if ($total_left_amount > 0) {
            $this->sendPaymentNotifications($driver, $total_left_amount, $vehicle);

        }
        return null;
    }
}
