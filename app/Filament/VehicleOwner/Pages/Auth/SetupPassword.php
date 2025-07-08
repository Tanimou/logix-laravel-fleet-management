<?php

namespace App\Filament\VehicleOwner\Pages\Auth;

use App\Models\User;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Component;
use Filament\Http\Responses\Auth\Contracts\PasswordResetResponse;
use Filament\Notifications\Notification;
use Filament\Pages\Auth\PasswordReset\ResetPassword as BaseResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;
use App\Enums\OwnerTypeEnum;
use Illuminate\Support\Facades\Auth;
use App\Models\VehicleOwner;
use App\Enums\ContractTypeEnum;

class SetupPassword extends BaseResetPassword
{
    protected static string $view = 'filament-panels::pages.auth.password-reset.reset-password';
    
    public function mount(?string $email = null, ?string $token = null): void
    {
        // Log all request parameters for debugging
        Log::info('Password setup request received', [
            'all_params' => request()->all(),
            'email' => $email ?? request()->query('email'),
            'token' => $token ?? request()->query('token'),
        ]);

        $this->token = $token ?? request()->query('token');
        $this->email = $email ?? request()->query('email');

        // Validate required parameters
        if (!$this->token || !$this->email) {
            Log::error('Missing required parameters for password setup', [
                'token_exists' => !empty($this->token),
                'email_exists' => !empty($this->email),
            ]);
            
            $this->showInvalidLinkNotification();
            return;
        }



        $vehicleOwner = VehicleOwner::where('email', request()->query('email'))->first();

        if (!$vehicleOwner || $vehicleOwner->companyAccount->company->contract_type !== ContractTypeEnum::LEASING) {
            Log::error('Password setup failed: Vehicle owner is not part of a leasing company', [
                'email' => $this->email,
            ]);
            
            $this->showInvalidLinkNotification();
            return;
        }
        
        // Enhanced token validation - try multiple validation strategies
        $validToken = false;
        
        // Strategy 1: Direct comparison
        if ($this->token === $vehicleOwner->password_reset_token) {
            $validToken = true;
        }
        // Strategy 2: Compare URL-decoded tokens (in case token was URL-encoded)
        else if (urldecode($this->token) === $vehicleOwner->password_reset_token) {
            $validToken = true;
        }
        // Strategy 3: Case-insensitive comparison
        else if (strtolower($this->token) === strtolower($vehicleOwner->password_reset_token)) {
            $validToken = true;
        }
        
        if (!$validToken) {
            Log::error('Password setup failed: Token mismatch using all strategies', [
                'email' => $this->email,
                'url_token' => $this->token,
                'db_token' => $vehicleOwner->password_reset_token,
            ]);
            
            $this->showInvalidLinkNotification();
            return;
        }

        // Fill the form with email
        $this->form->fill([
            'email' => $this->email,
        ]);
    }

    public function resetPassword(): ?PasswordResetResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            Notification::make()
                ->title('Trop de tentatives')
                ->body('Veuillez attendre ' . $exception->secondsUntilAvailable . ' secondes avant de réessayer.')
                ->danger()
                ->send();

            return null;
        }

        $data = $this->form->getState();
        
        // Find user by email
        $vehicleOwner = VehicleOwner::where('email', $this->email)->first();

        if (!$vehicleOwner) {
            Log::error('Password setup submission failed: Vehicle owner not found', [
                'email' => $this->email,
            ]);
            
            $this->showInvalidLinkNotification();
            return null;
        }

        if ($vehicleOwner->companyAccount->company->contract_type !== ContractTypeEnum::LEASING) {
            Log::error('Password setup submission failed: Vehicle owner is not part of a leasing company', [
                'email' => $this->email,
            ]);
            
            $this->showInvalidLinkNotification();
            return null;
        }
        
        // Enhanced token validation - try multiple strategies
        $validToken = false;
        
        // Strategy 1: Direct comparison
        if ($this->token === $vehicleOwner->password_reset_token) {
            $validToken = true;
        }
        // Strategy 2: Compare URL-decoded tokens
        else if (urldecode($this->token) === $vehicleOwner->password_reset_token) {
            $validToken = true;
        }
        // Strategy 3: Case-insensitive comparison
        else if (strtolower($this->token) === strtolower($vehicleOwner->password_reset_token)) {
            $validToken = true;
        }
        
        if (!$validToken) {
            Log::error('Password setup submission failed: Token mismatch using all strategies', [
                'email' => $this->email,
                'url_token' => $this->token,
                'db_token' => $vehicleOwner->password_reset_token,
            ]);
            
            $this->showInvalidLinkNotification();
            return null;
        }

        try {
            // Update vehicle owner's password and clear the token
            $vehicleOwner->owner_password = Hash::make($data['password']);
            $vehicleOwner->password_reset_token = null;
            $vehicleOwner->save();
            
            Log::info('Password set successfully for vehicle owner', ['email' => $this->email]);

            Notification::make()
                ->title('Mot de passe créé avec succès')
                ->body('Votre mot de passe a été créé. Vous pouvez maintenant vous connecter avec votre nouveau mot de passe.')
                ->success()
                ->send();
            
            // Redirect to login page after successful password reset
            $this->redirect('/vehicleowner/login'); // Return the proper response type that matches the parent class
            return null;
        } catch (\Exception $e) {
            Log::error('Failed to update user password', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            Notification::make()
                ->title('Erreur lors de la création du mot de passe')
                ->body('Une erreur est survenue lors de la création de votre mot de passe. Veuillez réessayer ou contacter le support.')
                ->danger()
                ->send();
                
            return null;
        }
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('Email')
            ->disabled()
            ->dehydrated(false);
    }

    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('password')
            ->label('Mot de passe')
            ->password()
            ->required()
            ->rule(Password::default())
            ->minLength(8)
            ->same('passwordConfirmation')
            ->validationAttribute('mot de passe');
    }

    protected function getPasswordConfirmationFormComponent(): Component
    {
        return TextInput::make('passwordConfirmation')
            ->label('Confirmer le mot de passe')
            ->password()
            ->required()
            ->dehydrated(false);
    }

    public function getTitle(): string
    {
        return 'Créer votre mot de passe';
    }

    public function getHeading(): string
    {
        return 'Créer votre mot de passe';
    }

    protected function showInvalidLinkNotification(): void
    {
        Notification::make()
            ->title('Lien invalide')
            ->body('Le lien que vous avez utilisé est invalide. Veuillez contacter votre administrateur pour obtenir un nouveau lien.')
            ->warning()
            ->persistent()
            ->send();
            
        $this->redirect('/vehicleowner/login');
    }

    public static function getSlug(): string
    {
        return 'auth/register';
    }
}
