<?php

// use App\Http\Controllers\PasswordSetupController;
use App\Filament\User\Pages\Auth\SetupPassword;
use App\Filament\VehicleOwner\Pages\Auth\SetupPassword as VehicleOwnerSetupPassword;
use App\Http\Controllers\NotificationTestController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\FcmController;


// Password setup routes
// Route::get('/password-setup', [PasswordSetupController::class, 'showForm'])->name('password.setup');
// Route::post('/password-setup', [PasswordSetupController::class, 'processForm'])->name('password.setup.process');

// Any other existing routes...
// Password setup route - must be a signed URL and accessible by guests
Route::get('/user/auth/register', SetupPassword::class)
    ->name('filament.user.auth.register');
Route::get('/vehicleowner/auth/register', VehicleOwnerSetupPassword::class)
    ->name('filament.vehicleowner.auth.register');

Route::redirect('/', '/user/login');
Route::redirect('/vehicleowner', '/vehicleowner/login');

// Firebase notification test routes (only in development)
if (config('app.debug')) {

Route::get('/test/firebase-debug', function () {
    return view('test.firebase-debug');
})->name('test.firebase.debug');

Route::get('/test/fcm-integration', function () {
    return view('test.fcm-integration-test');
})->name('test.fcm.integration');

// FCM Token management (authenticated routes)
Route::middleware(['web'])->group(function () {
    Route::get('/fcm/auth-check', [FcmController::class, 'authCheck'])->name('fcm.auth-check');
});
Route::post('/payment/webhook', [\App\Http\Controllers\Api\PaymentController::class, 'waveWebhook']);

Route::middleware(['web', 'auth:web'])->group(function () {
    Route::post('/fcm/token', [FcmController::class, 'store'])->name('fcm.store');
    Route::get('/fcm/config', [FcmController::class, 'config'])->name('fcm.config');
});
}
