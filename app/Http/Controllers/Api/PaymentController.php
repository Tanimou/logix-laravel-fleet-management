<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use App\Models\DriverAssignment;
use App\Models\Fleet;
use App\Models\VehicleContract;
use Carbon\Carbon;

class PaymentController extends Controller
{
    public function getTransactions(Request $request)
{
    $driver = Auth::user();
    $driver_payments = \App\Models\DriverPayment::where('driver_id', $driver->id)->get();
    $results = [];
    foreach ($driver_payments as $payment) {
        $remainder = \App\Models\Remainder::where('payment_id', $payment->id)->first();
        $driver_app_transaction = \App\Models\DriverAppTransaction::where('payment_id', $payment->id)
            ->orderByDesc('created_at')
            ->first();
        $transaction = $driver_app_transaction;
        $remainder_dict = null;
        if ($remainder) {
            $vehicle = $remainder->vehicle;
            $vehicle_label = $vehicle && $vehicle->plate_number !== 'PNP'
                ? $vehicle->plate_number
                : ($vehicle ? $vehicle->temporary_plate_number : null);
            $remainder_dict = [
                'id' => $remainder->id,
                'amount' => $remainder->amount,
                'status' => $remainder->status,
                'remainder_date' => $remainder->remainder_date ? Carbon::parse($remainder->remainder_date)->format('D, d M Y H:i:s') . ' GMT' : "",
                'payment_id' => $remainder->payment_id,
                'vehicle' => $vehicle_label,
            ];
        }
        $results[] = [
            'id' => $transaction ? $transaction->id : null,
            'pay_amount' =>   ($payment->pay_amount == 0 ? $payment->left_amount : $payment->pay_amount),
            'left_amount' =>  round(floatval($payment->left_amount), 2),
            'payment_reference' => $payment->payment_reference,
            'payment_method' => $payment->payment_method,
            'created_at' => Carbon::parse($payment->payment_date)->format('D, d M Y H:i:s') . ' GMT',
            'status' => $payment->status,
            'wave_launch_url' => $transaction ? $transaction->wave_launch_url : '',
            'transaction_status' => $payment->status,
            // Modified: formatting the date with Carbon
            'when_expires' => $transaction && $transaction->when_expires ? Carbon::parse($transaction->when_expires)->format('D, d M Y H:i:s') . ' GMT' : "",
            'when_completed' => $transaction && $transaction->when_completed ? Carbon::parse($transaction->when_completed)->format('D, d M Y H:i:s') . ' GMT' : "",
            'remainder' => $remainder_dict ? $remainder_dict : null,
        ];
    }
    usort($results, function ($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    return response()->json([
        'message' => 'Transactions successfull',
        'status' => 'success',
        'data' => $results,
    ], 200,[], JSON_PRESERVE_ZERO_FRACTION | JSON_NUMERIC_CHECK);
}

    public function getDriverRemainders()
    {
        $driver = Auth::user();
        $remainders = \App\Models\Remainder::where('driver_id', $driver->id)
            ->with(['vehicle', 'payment'])
            ->orderByDesc('remainder_date')
            ->get();
        $transactions = $remainders->map(function ($remainder) {
            $vehicle = $remainder->vehicle;
            $vehicle_label = $vehicle && $vehicle->plate_number !== 'PNP' ? $vehicle->plate_number : ($vehicle ? $vehicle->temporary_plate_number : null);
            return [
                'id' => $remainder->id,
                'amount' => $remainder->amount,
                'remainder_date' => $remainder->remainder_date ? $remainder->remainder_date->format('d-m-Y H:i:s') : null,
                'vehicle' => $vehicle_label,
                'status' => $remainder->status,
                'payment_id' => $remainder->payment_id,
            ];
        });
        return response()->json([
            'data' => $transactions,
            'status' => 'success',
            'message' => 'Drivers remainders retrieval successfull',
        ], 200);
    }

    public function payRemainders(Request $request)
    {
        $driver = Auth::user();
        $data = $request->all();
        $remainder_ids = $data['remainder_ids'] ?? [];
        $expected_total = $data['expected_total'] ?? null;
        if (empty($remainder_ids) || !$expected_total) {
            return response()->json([
                'message' => 'Données manquantes: IDs des reliquats ou montant total',
                'status' => 'error',
            ], 404);
        }
        $company_settings = \App\Models\CompanyAccountSettings::where('company_account_id', $driver->company_account_id)->first();
        $wave_api_key = $company_settings->settings['wave_params']['wave_api_key'] ?? null;
        if (!$wave_api_key) {
            return response()->json(['message' => 'Configuration Wave manquante', 'status' => 'error'], 500);
        }
        $remainders = \App\Models\Remainder::whereIn('id', $remainder_ids)->get();
        if ($remainders->isEmpty()) {
            return response()->json([
                'message' => 'Pas de reliquats trouvé',
                'status' => 'success',
                'data' => [],
            ], 200);
        }
        foreach ($remainders as $remainder) {
            if ($remainder->status == 'paid') {
                return response()->json(['message' => 'Le reliquat a été déja payé', 'status' => 'error'], 404);
            }
            $current_transaction = \App\Models\DriverAppTransaction::where('payment_id', $remainder->payment_id)
                ->orderByDesc('transaction_date')
                ->first();
            return $this->regeneratePaymentUrl($current_transaction->id);
        }
    }

    public function regeneratePaymentUrl($id)
    {
        try {
            $transaction = \App\Models\DriverAppTransaction::find($id);
            if (!$transaction) {
                return response()->json(['message' => 'Transaction non trouvé', 'status' => 'error'], 404);
            }
            $driver_payment = \App\Models\DriverPayment::find($transaction->payment_id);
            if (!$driver_payment) {
                return response()->json(['message' => 'Paiement non trouvé', 'status' => 'error'], 404);
            }
            if ($driver_payment->status == 'completed') {
                return response()->json(['message' => 'Paiement déja complété', 'status' => 'error'], 400);
            }
            $company_settings = \App\Models\CompanyAccountSettings::where('company_account_id', $transaction->driver->company_account_id)->first();
            $wave_api_key = $company_settings->settings['wave_params']['wave_api_key'] ?? null;
            if (!$wave_api_key) {
                return response()->json(['message' => 'Wave API key configuration missing', 'status' => 'error'], 500);
            }
            // Simulate payment regeneration logic
            $now = now();
            if ($driver_payment->status == 'partially_completed' && $transaction->status == 'completed') {
                // Create new transaction
                $rest_endpoint = config('services.rest_endpoint.url');
                $checkout_params = [
                    'amount' => (string) $driver_payment->left_amount,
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
                $newTransaction = \App\Models\DriverAppTransaction::create([
                    'driver_id' => $driver_payment->driver_id,
                    'payment_id' => $driver_payment->id,
                    'amount' => $driver_payment->left_amount,
                    'wave_transaction_id' => $payment_data['id'] ?? null,
                    'transaction_date' => $now,
                    'status' => 'pending',
                    'wave_launch_url' => $payment_data['wave_launch_url'] ?? null,
                    'when_expires' => $payment_data['when_expires'] ?? null,
                    'transaction_status' => 'pending',
                ]);
                return response()->json([
                    'message' => 'Transaction created successfully',
                    'status' => 'success',
                    'data' => $payment_data['wave_launch_url'],
                ], 200);
            }
            if ($transaction->status != 'completed' && $transaction->when_expires && $now->gt($transaction->when_expires)) {
                // Update existing transaction
                $rest_endpoint = config('services.rest_endpoint.url');
                $checkout_params = [
                    'amount' => (string) $transaction->amount,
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
                }                $transaction->wave_transaction_id = $payment_data['id'];
                $transaction->wave_launch_url = $payment_data['wave_launch_url'];
                $transaction->when_expires = $payment_data['when_expires'];
                $transaction->save();
                return response()->json([
                    'message' => 'Transaction updated successfully',
                    'status' => 'success',
                    'data' => $payment_data['wave_launch_url'],
                ], 200);
            }
            return response()->json([
                'message' => 'Reliquats en attente de paiement',
                'data' => $transaction->wave_launch_url,
                'status' => 'success',
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => 'An error occurred: ' . $e->getMessage(), 'status' => 'error'], 500);
        }
    }


    public function paymentSuccess()
    {
        // Return a simple HTML page instead of a JSON response
        return response("<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <title>Success</title>
</head>
<body>
    <h1>Success</h1>
    <p>The operation a été un succès. Vous pouvez maintenant fermer cette page et retourner à l'application mobile</p>
</body>
</html>", 200)->header('Content-Type', 'text/html');
    }

    public function paymentError()
    {
        return response("<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <title>Error</title>
</head>
<body>
    <h1>Error</h1>
    <p>Une erreur s'est produite lors du paiement. Veuillez réessayer plus tard.</p>
</body>
</html>", 200)->header('Content-Type', 'text/html');
    }

    public function waveWebhook(Request $request)
    {
        Log::info('Wave webhook received', [
            'headers' => $request->headers->all(),
            'body' => $request->getContent(),
        ]);
        $raw_body = $request->getContent();
        $received_signature = $request->header('Wave-Signature');
        $settings = \App\Models\CompanyAccountSettings::whereNotNull('settings->wave_params')->get();
        foreach ($settings as $setting) {
            $webhook_secret = $setting->settings['wave_params']['wave_webhook_secret'] ?? null;
            if ($received_signature && $webhook_secret) {
                if (!$this->validateWaveSignature($received_signature, $raw_body, $webhook_secret)) {
                    continue;
                }
                try {
                    $event = json_decode($raw_body, true);
                    $this->handleWaveEvent($event);
                    return response()->json(['status' => 'success'], 200);
                } catch (\Exception $e) {
                    return response()->json(['status' => 'invalid JSON'], 400);
                }
            }
        }
        return response()->json(['status' => 'invalid signature'], 400);
    }

    private function validateWaveSignature($wave_signature, $raw_body, $webhook_secret)
    {
        $parts = explode(',', $wave_signature);
        $timestamp = explode('=', $parts[0])[1];
        $signatures = array_map(function($s) { return explode('=', $s)[1]; }, array_slice($parts, 1));
        $payload = $timestamp . $raw_body;
        $calculated_signature = hash_hmac('sha256', $payload, $webhook_secret);
        return in_array($calculated_signature, $signatures);
    }

    private function handleWaveEvent($event)
    {
        $event_type = $event['type'] ?? null;
        $data = $event['data'] ?? [];
        Log::info('Wave webhook event received', [
            'event_type' => $event_type,
            'data' => $data,
        ]);
        if ($event_type === 'checkout.session.completed') {
            $wave_transaction_id = $data['id'] ?? null;
            Log::info('Processing payment success for transaction', [
                'wave_transaction_id' => $wave_transaction_id,
            ]);
            $transaction = \App\Models\DriverAppTransaction::where('wave_transaction_id', $wave_transaction_id)->first();
            if ($transaction->status == 'completed') {
                return response()->json(['message' => 'Transaction already completed'], 400);
            }
            $this->handlePaymentSuccess($data);
        } elseif ($event_type === 'checkout.session.payment_failed') {
            $this->handlePaymentFailure($data);
        }
    }

    private function handlePaymentSuccess($data)
    {
        $wave_transaction_id = $data['id'] ?? null;
        $transaction = \App\Models\DriverAppTransaction::where('wave_transaction_id', $wave_transaction_id)->first();
        if ($transaction && $transaction->status !== 'completed') {
            $transaction->transaction_type = 'payment_success';
            $transaction->status = 'completed';
            $transaction->when_completed = $data['when_completed'] ?? now();
            $transaction->save();
            $driver_payment = \App\Models\DriverPayment::find($transaction->payment_id);
            if ($driver_payment) {
                $transaction_amount = $transaction->amount;
                $driver_payment->pay_amount += $transaction_amount;
                $driver_payment->left_amount -= $transaction_amount;
                if ($driver_payment->left_amount > 0 && $driver_payment->pay_amount > 0) {
                    $driver_payment->status = 'partially_completed';
                } elseif ($driver_payment->left_amount == 0) {
                    $driver_payment->status = 'completed';
                }
                $driver_payment->save();
                // Handle remainder
                $remainder = \App\Models\Remainder::where([
                    ['driver_id', $driver_payment->driver_id],
                    ['vehicle_id', $driver_payment->vehicle_id],
                    ['payment_id', $driver_payment->id],
                ])->first();
                if ($driver_payment->left_amount > 0 && !$remainder) {
                    \App\Models\Remainder::create([
                        'company_account_id' => $driver_payment->driver->company_account_id,
                        'vehicle_id' => $driver_payment->vehicle_id,
                        'remainder_date' => now(),
                        'driver_id' => $driver_payment->driver_id,
                        'amount' => $driver_payment->left_amount,
                        'status' => 'unpaid',
                        'payment_id' => $driver_payment->id,
                    ]);
                } elseif ($driver_payment->left_amount == 0 && $remainder) {
                    $remainder->status = 'paid';
                    $remainder->save();
                }
            }
            $this->logAction($transaction->driver_id, 'payment_success', 'Payment succeeded with transaction id: ' . $wave_transaction_id);
        }
    }

    private function handlePaymentFailure($data)
    {
        $wave_transaction_id = $data['id'] ?? null;
        $transaction = \App\Models\DriverAppTransaction::where('wave_transaction_id', $wave_transaction_id)->first();
        if ($transaction) {
            $transaction->transaction_type = 'payment_error';
            $transaction->status = 'failed';
            $transaction->save();
            $driver_payment = \App\Models\DriverPayment::find($transaction->payment_id);
            if ($driver_payment) {
                $remainder = \App\Models\Remainder::where([
                    ['driver_id', $driver_payment->driver_id],
                    ['vehicle_id', $driver_payment->vehicle_id],
                    ['payment_id', $driver_payment->id],
                ])->first();
                if (!$remainder) {
                    \App\Models\Remainder::create([
                        'company_account_id' => $driver_payment->driver->company_account_id,
                        'vehicle_id' => $driver_payment->vehicle_id,
                        'remainder_date' => now(),
                        'driver_id' => $transaction->driver_id,
                        'amount' => $driver_payment->left_amount,
                        'status' => 'unpaid',
                        'payment_id' => $driver_payment->id,
                    ]);
                } else {
                    $remainder->amount = $driver_payment->left_amount;
                    $remainder->remainder_date = now();
                    $remainder->save();
                }
            }
            $this->logAction($transaction->driver_id, 'payment_failure', 'Payment failed with transaction id: ' . $wave_transaction_id);
        }
    }

    private function logAction($user_id, $action_type, $description)
    {
        \App\Models\ActionLogs::create([
            'user_id' => $user_id,
            'action_type' => $action_type,
            'description' => $description,
            'timestamp' => now(),
        ]);
    }

    public function renewTransaction(Request $request, $transaction_id)
    {
        try {
            $transaction = \App\Models\DriverAppTransaction::find($transaction_id);
            if (!$transaction) {
                return response()->json(['message' => 'Transaction non trouvé', 'status' => 'error'], 404);
            }
            $driver_payment = \App\Models\DriverPayment::find($transaction->payment_id);
            if (!$driver_payment) {
                return response()->json(['message' => 'Paiement non trouvé', 'status' => 'error'], 404);
            }
            $company_settings = \App\Models\CompanyAccountSettings::where('company_account_id', $transaction->driver->company_account_id)->first();
            $wave_api_key = $company_settings->settings['wave_params']['wave_api_key'] ?? null;
            if (!$wave_api_key) {
                return response()->json(['message' => 'Clé wave api non trouvé', 'status' => 'error'], 404);
            }
            // Simulate initiate_payment (replace with real API call)
            $rest_endpoint = config('services.rest_endpoint.url');
            $checkout_params = [
                'amount' => (string) $transaction->amount,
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
            }            $transaction->wave_transaction_id = $payment_data['id'];
            $transaction->transaction_date = now();
            $transaction->status = 'pending';
            $transaction->wave_launch_url = $payment_data['wave_launch_url'];
            $transaction->when_expires = $payment_data['when_expires'];
            $transaction->transaction_status = 'pending';
            $transaction->save();
            return response()->json([
                'message' => 'Transaction renouvelée avec success',
                'status' => 'success',
                'data' => $payment_data['wave_launch_url'],
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error when renewing transaction: ' . $e->getMessage()], 500);
        }
    }

  public function getVehicleContractAmountRange(Request $request)
{
    $driver = Auth::user();

    /* 1. Affectation active */
    $driverAssignment = DriverAssignment::where('driver_id', $driver->id)
        ->where('status', 'active')
        ->first();

    if (! $driverAssignment) {
        return response()->json([
            'message' => "Affectation non trouvée pour le conducteur {$driver->full_name}",
            'status'  => 'error',
        ], 403);
    }

    /* 2. Dernière flotte contenant ce véhicule */
    $fleet = Fleet::where('company_account_id', $driver->company_account_id)
        ->where('vehicle_ids', 'like', '%"'.$driverAssignment->vehicle_id.'"%')
        ->latest()           // équivaut à orderByDesc('created_at')
        ->first();

    if (! $fleet || ! $fleet->vehicle_contract_id) {
        return response()->json([
            'message' => 'Contrat non défini pour le véhicule',
            'status'  => 'error',
        ], 403);
    }

    /* 3. Contrat lié à la flotte */
    $contract = VehicleContract::find($fleet->vehicle_contract_id);

    if (! $contract) {
        return response()->json([
            'message' => 'Contrat non défini pour le véhicule',
            'status'  => 'error',
        ], 403);
    }

    return response()->json([
        'message' => 'Montant du contrat récupéré avec succès',
        'status'  => 'success',
        'data'    => [
            'minimum_amount' => (int) $contract->minimum_amount,
            'maximum_amount' => (int) $contract->maximum_amount,
        ],
    ]);
}

}
