<?php

// use App\Http\Controllers\PasswordSetupController;
use App\Filament\User\Pages\Auth\SetupPassword;
use Illuminate\Support\Facades\Route;

// Password setup routes
// Route::get('/password-setup', [PasswordSetupController::class, 'showForm'])->name('password.setup');
// Route::post('/password-setup', [PasswordSetupController::class, 'processForm'])->name('password.setup.process');

// Any other existing routes...
// Password setup route - must be a signed URL and accessible by guests
Route::get('/user/auth/register', SetupPassword::class)
    ->name('filament.user.auth.register');

Route::get('/', function () {
    return view('welcome');
});
