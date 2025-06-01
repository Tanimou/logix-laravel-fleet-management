<?php
namespace App\Filament\User\Resources\UserResource\Pages;

use App\Filament\User\Resources\UserResource;
use Filament\Resources\Pages\CreateRecord;
use App\Notifications\SetupPasswordNotification;
use Illuminate\Support\Str;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;
    
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
    
    protected function handleRecordCreation(array $data): Model
    {
        // Generate a random password reset token
        $token = Str::random(60);
        
        // Add the token to the data
        $data['password_reset_token'] = $token;
        
        // Create a temporary password (this will be reset by the user)
        $data['password'] = bcrypt(Str::random(16));
        $data['is_super_user'] = false; // Default to false unless specified otherwise
        
        // Create the user
        $user = static::getModel()::create($data);
        
        // Send the password setup notification
        $user->notify(new SetupPasswordNotification($token));
        
        // Show success notification about the email
        Notification::make()
            ->title('User created successfully')
            ->body('A password setup email has been sent to the user.')
            ->success()
            ->send();
            
        return $user;
    }
}