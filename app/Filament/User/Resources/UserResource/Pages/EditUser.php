<?php
namespace App\Filament\User\Resources\UserResource\Pages;

use App\Filament\User\Resources\UserResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use App\Notifications\SetupPasswordNotification;
use Illuminate\Support\Str;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;
    
    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
    
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
    
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        // Check if email has changed
        $emailChanged = $record->email !== $data['email'];
        
        // Update the record with the new data
        $record->update($data);
        
        // If email changed, send a password setup email
        if ($emailChanged) {
            // Generate a random password reset token
            $token = Str::random(60);
            
            // Update user with the token
            $record->update([
                'password_reset_token' => $token
            ]);
            
            // Send the password setup notification
            $record->notify(new SetupPasswordNotification($token));
            
            // Show success notification
            Notification::make()
                ->title('Email updated successfully')
                ->body('A password setup email has been sent to the new email address.')
                ->success()
                ->send();
        }
        
        return $record;
    }
}