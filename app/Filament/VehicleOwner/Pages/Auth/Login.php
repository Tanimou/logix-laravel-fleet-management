<?php

namespace App\Filament\VehicleOwner\Pages\Auth;

use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Facades\Filament;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Form;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Models\Contracts\FilamentUser;
use Filament\Notifications\Notification;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use App\Models\VehicleOwner;
use App\Enums\OwnerTypeEnum;

class Login extends BaseLogin
{
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('email')
                    ->label('Email')
                    ->required()
                    ->autocomplete()
                    ->autofocus(),
                $this->getPasswordFormComponent(),
                $this->getRememberFormComponent(),
            ])
            ->statePath('data');
    }

    protected function getCredentialsFromFormData(array $data): array
    {
        return [
            'email' => $data['email'],
            'password' => $data['password'], // Use 'password' for Laravel Auth, but it will match against 'owner_password'
        ];
    }

    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            Notification::make()
                ->title(__('filament-panels::pages/auth/login.notifications.throttled.title', [
                    'seconds' => $exception->secondsUntilAvailable,
                    'minutes' => ceil($exception->secondsUntilAvailable / 60),
                ]))
                ->body(__('filament-panels::pages/auth/login.notifications.throttled.body', [
                    'seconds' => $exception->secondsUntilAvailable,
                    'minutes' => ceil($exception->secondsUntilAvailable / 60),
                ]))
                ->danger()
                ->send();

            return null;
        }

        $data = $this->form->getState();
        
        // Find the vehicle owner first
        $vehicleOwner = VehicleOwner::where('email', $data['email'])->first();

        if (!$vehicleOwner) {
            throw ValidationException::withMessages([
                'data.email' => __('filament-panels::pages/auth/login.messages.failed'),
            ]);
        }

        // Validation for active user
        if (!$vehicleOwner->is_active) {
            throw ValidationException::withMessages([
                'data.email' => __('Your account is inactive. Please contact the administrator.'),
            ]);
        }

        // Check password manually since we use owner_password field
        if (!$vehicleOwner->checkPassword($data['password'])) {
            throw ValidationException::withMessages([
                'data.email' => __('filament-panels::pages/auth/login.messages.failed'),
            ]);
        }

        // Manually log in the user using the vehicleowner guard
        Auth::guard('vehicleowner')->login($vehicleOwner, $data['remember'] ?? false);

        Log::info('VehicleOwner successfully authenticated', [
            'user_id' => $vehicleOwner->id,
            'email' => $vehicleOwner->email,
            'guard' => 'vehicleowner',
            'authenticated' => Auth::guard('vehicleowner')->check(),
        ]);

        session()->regenerate();

        return app(LoginResponse::class);
    }
}
