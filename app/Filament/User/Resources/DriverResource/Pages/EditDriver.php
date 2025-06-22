<?php

namespace App\Filament\User\Resources\DriverResource\Pages;

use App\Filament\User\Resources\DriverResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditDriver extends EditRecord
{
    protected static string $resource = DriverResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
            Actions\Action::make('toggleActive')
                ->label(fn () => $this->record->is_active ? 'Deactivate' : 'Activate')
                ->icon(fn () => $this->record->is_active ? 'heroicon-o-x-circle' : 'heroicon-o-check-circle')
                ->color(fn () => $this->record->is_active ? 'danger' : 'success')
                ->requiresConfirmation()
                ->action(function () {
                    $this->record->update([
                        'is_active' => !$this->record->is_active
                    ]);
                    
                    $status = $this->record->is_active ? 'activated' : 'deactivated';
                    $this->notify('success', "Driver successfully {$status}.");
                }),
        ];
    }
    //mutateFormDataBeforeCreate to verify and format phone number and assign it to username
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['phone_number'] = \App\Services\PhoneNumberService::verifyAndFormatPhoneNumber($data['phone_number'], 'CI');
        $data['username'] = $data['phone_number'];  

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}