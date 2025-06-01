<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Notifications\SetupPasswordNotification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;
use Filament\Notifications\Notification;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['password_reset_token'] = Str::random(64);
        $data['username'] = $data['email'];
        return $data;
    }

    protected function afterCreate(): void
    {
        // Send password creation email
        $user = $this->record;
        $user->notify(new SetupPasswordNotification($user->password_reset_token));

        Notification::make()
            ->title('Password creation email sent')
            ->body('An email has been sent to ' . $user->email . ' to set up their password.')
            ->success()
            ->send();
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
