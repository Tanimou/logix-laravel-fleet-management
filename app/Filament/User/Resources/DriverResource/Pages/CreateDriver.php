<?php

namespace App\Filament\User\Resources\DriverResource\Pages;

use App\Filament\User\Resources\DriverResource;
use App\Notifications\DriverPasswordNotification;
use App\Services\PasswordGenerator;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Notification as LaravelNotification;
use Illuminate\Support\Str;
use App\Services\PhoneNumberService;
use Filament\Notifications\Notification;

use Illuminate\Support\Facades\Auth;

class CreateDriver extends CreateRecord
{
    protected static string $resource = DriverResource::class;
    protected string $plainPassword;
    
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['id'] = (string) Str::uuid();
        $user = Auth::user();
        $data['company_account_id'] = $user->company_account_id;
        $data['phone_number'] = PhoneNumberService::verifyAndFormatPhoneNumber($data['phone_number'], 'CI');
        $data["username"] = $data["phone_number"];
        // Generate a new password
        $password = PasswordGenerator::generate();
        
        // Store the plain password temporarily
        $this->plainPassword = $password;
        
        // Set the password using the model's method
        $model = new ($this->getModel())();
        $model->set_password($password);
        $data['password_hash'] = $model->password_hash;
        
        return $data;
    }
    
    protected function afterCreate(): void
    {
        // Get the current authenticated user
        $user = Auth::user();
        
        // Send notification with the generated password
        $user->notify(new DriverPasswordNotification(
            password: $this->plainPassword,
            driverFullName: $this->record->full_name
        ));

        Notification::make()
        ->title('Driver creation successful')
        ->body('An email has been sent to ' . $user->email . ' with the driver password.')
        ->success()
        ->send();

    }
    
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}