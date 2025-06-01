<?php

namespace App\Filament\User\Resources\VehicleResource\Pages;

use App\Filament\User\Resources\VehicleResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditVehicle extends EditRecord
{
    protected static string $resource = VehicleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
            Actions\Action::make('changeStatus')
                ->label('Change Status')
                ->color('warning')
                ->icon('heroicon-o-arrows-right-left')
                ->form([
                    \Filament\Forms\Components\Select::make('status')
                        ->label('New Status')
                        ->options([
                            'Disponible' => 'Available',
                            'inactif' => 'Inactive',
                            'maintenance' => 'Maintenance',
                            'En service' => 'In Service',
                        ])
                        ->required(),
                ])
                ->action(function (EditVehicle $livewire, array $data): void {
                    $livewire->record->update([
                        'status' => $data['status'],
                    ]);
                    
                    \Filament\Notifications\Notification::make()
                        ->title('Status updated successfully')
                        ->success()
                        ->send();
                }),
        ];
    }
    
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}