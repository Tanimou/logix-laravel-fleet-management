<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API V2 Routes
|--------------------------------------------------------------------------
*/

Route::post('/drivers/auth', [\App\Http\Controllers\Api\DriverAuthController::class, 'login']);
Route::middleware('auth:sanctum')->post('/drivers/check-in', [\App\Http\Controllers\Api\DriverCheckInController::class, 'checkIn']);
Route::middleware('auth:sanctum')->post('/drivers/check-out', [\App\Http\Controllers\Api\DriverCheckOutController::class, 'checkOut']);
Route::middleware('auth:sanctum')->get('/drivers/transactions', [\App\Http\Controllers\Api\PaymentController::class, 'getTransactions']);
Route::middleware('auth:sanctum')->get('/drivers/remainders', [\App\Http\Controllers\Api\PaymentController::class, 'getDriverRemainders']);
Route::middleware('auth:sanctum')->post('/drivers/remainders/pay', [\App\Http\Controllers\Api\PaymentController::class, 'payRemainders']);
Route::get('/drivers/payments/regenerate_url/{id}', [\App\Http\Controllers\Api\PaymentController::class, 'regeneratePaymentUrl']);
Route::middleware('auth:sanctum')->get('/vehicle/contract/amount-range', [\App\Http\Controllers\Api\PaymentController::class, 'getVehicleContractAmountRange']);
Route::get('/payments/success', [\App\Http\Controllers\Api\PaymentController::class, 'paymentSuccess']);
Route::get('/payments/error', [\App\Http\Controllers\Api\PaymentController::class, 'paymentError']);
Route::post('/payment/webhook', [\App\Http\Controllers\Api\PaymentController::class, 'waveWebhook']);
Route::post('/transactions/renewal/{transaction_id}', [\App\Http\Controllers\Api\PaymentController::class, 'renewTransaction']);
