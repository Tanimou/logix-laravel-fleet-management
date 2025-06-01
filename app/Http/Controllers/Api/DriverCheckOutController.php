<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\DriverAssignment;
use App\Models\Fleet;
use App\Models\VehicleContract;
use App\Models\CompanyAccountSettings;
use App\Models\DriverPayment;
use App\Models\DriverAppTransaction;
use Carbon\Carbon;

class DriverCheckOutController extends Controller
{
    public function checkOut(Request $request)
    {
        $data = $request->all();
        $driver = Auth::user();
        $vehicle_id = $data['vehicle_id'] ?? null;
        $deposit_amount = $data['deposit'] ?? null;
        $vehicule_lat = $data['lat'] ?? null;
        $vehicule_long = $data['long'] ?? null;
        $check_date = Carbon::now('UTC');

        $vehicle = Vehicle::find($vehicle_id);
        if (!$vehicle) {
            return response()->json(['message' => 'Véhicule non trouvé', 'status' => 'error'], 404);
        }
        if (!$driver) {
            return response()->json(['message' => 'Chauffeur non trouvé', 'status' => 'error'], 404);
        }
        // Check driver and vehicle company match
        if ($driver->company_account_id !== $vehicle->company_account_id) {
            return response()->json(['message' => 'Le chauffeur et le véhicule ne sont pas de la meme companie', 'status' => 'error'], 403);
        }
        // Find fleet contract for this vehicle and company
        $fleet_contract = Fleet::where('company_account_id', $driver->company_account_id)
            ->whereJsonContains('vehicle_ids', $vehicle_id)
            ->orderByDesc('created_at')
            ->first();
        if (!$fleet_contract) {
            return response()->json(['message' => 'Contrat non défini pour le véhicule', 'status' => 'error'], 403);
        }
        $vehicle_contract = VehicleContract::find($fleet_contract->vehicle_contract_id);
        if (!$vehicle_contract) {
            return response()->json(['message' => 'Contrat du véhicule introuvable', 'status' => 'error'], 403);
        }
        $minimum_deposit = $vehicle_contract->minimum_amount;
        $maximum_deposit = $vehicle_contract->maximum_amount;
        if (is_null($minimum_deposit) || is_null($maximum_deposit)) {
            return response()->json(['message' => 'Le montant minimum et maximum du dépôt ne sont pas définis', 'status' => 'error'], 400);
        }
        if ($minimum_deposit == $maximum_deposit && $deposit_amount != $minimum_deposit) {
            return response()->json(['message' => "Vous devez payer exactement $minimum_deposit", 'status' => 'error'], 400);
        }
        if ($minimum_deposit < $maximum_deposit && !($minimum_deposit <= $deposit_amount && $deposit_amount <= $maximum_deposit)) {
            return response()->json(['message' => "Le montant doit etre entre $minimum_deposit et $maximum_deposit", 'status' => 'error'], 400);
        }
        // Get Wave API key from company settings
        $company_settings = CompanyAccountSettings::where('company_account_id', $vehicle->company_account_id)->first();
        $wave_api_key = $company_settings->settings['wave_params']['wave_api_key'] ?? null;
        if (!$wave_api_key) {
            return response()->json(['message' => 'Check Out Failed. Please set a wave_api_key in order to checkout properly'], 500);
        }
        // Initiate payment with Wave
        $rest_endpoint = config('services.rest_endpoint.url');
        $checkout_params = [
            'amount' => (string) $deposit_amount,
            'currency' => 'XOF',
            'error_url' => $rest_endpoint . '/payments/error',
            'success_url' => $rest_endpoint . '/payments/success',
        ];
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $wave_api_key,
                'Content-Type' => 'application/json',
            ])->post(config('services.wave.url') . '/v1/checkout/sessions', $checkout_params);
            if (!$response->successful()) {
                Log::error('Wave payment error', ['response' => $response->body()]);
                return response()->json(['error' => 'Erreur lors de la création du paiement Wave'], 500);
            }
            $payment_data = $response->json();
        } catch (\Exception $e) {
            Log::error('Wave payment exception', ['exception' => $e]);
            return response()->json(['error' => 'Erreur lors de la création du paiement Wave'], 500);
        }
        // Check assignment
        $check_assignment = DriverAssignment::where('driver_id', $driver->id)
            ->where('vehicle_id', $vehicle_id)
            ->where('status', 'active')
            ->first();
        if (!$check_assignment) {
            return response()->json(['message' => 'Veuillez prendre un véhicule svp', 'status' => 'error'], 400);
        }
        // Create DriverPayment
        $new_driver_payment = DriverPayment::create([
            'driver_id' => $driver->id,
            'minimum_amount' => $minimum_deposit,
            'maximum_amount' => $maximum_deposit,
            'vehicle_id' => $vehicle_id,
            'pay_amount' => 0,
            'left_amount' => $maximum_deposit,
            'status' => 'pending',
            'payment_type' => 'checkout_payment',
            'payment_reference' => $payment_data['id'] ?? null,
            'payment_method' => 'wave',
            'payment_date' => $check_date,
        ]);
        // Create DriverAppTransaction
        DriverAppTransaction::create([
            'driver_id' => $driver->id,
            'payment_id' => $new_driver_payment->id,
            'amount' => $deposit_amount,
            'wave_transaction_id' => $payment_data['id'] ?? null,
            'transaction_date' => $check_date,
            'status' => 'pending',
            'wave_launch_url' => $payment_data['wave_launch_url'] ?? null,
            'when_expires' => $payment_data['when_expires'] ?? null,
            'transaction_status' => 'pending',
        ]);
        // Update assignment
        $location = $vehicule_lat . ',' . $vehicule_long;
        $check_assignment->assigned_to = $check_date;
        $check_assignment->check_out_location = $location;
        $check_assignment->status = 'inactive';
        $check_assignment->updated_at = $check_date;
        $check_assignment->save();
        // Update vehicle status
        $vehicle->status = 'Disponible';
        $vehicle->save();
        if ($vehicle_contract->status == 'expired') {
            return response()->json([
                'message' => 'Le contrat de ce véhicule est expiré. Paiement autorisé en mode exceptionnel',
                'check_out' => $check_assignment,
                'wave_url' => $payment_data['wave_launch_url'] ?? null,
            ], 200);
        }
        return response()->json([
            'message' => 'Check Out successful',
            'check_out' => $check_assignment,
            'wave_url' => $payment_data['wave_launch_url'] ?? null,
        ], 200);
    }
}
