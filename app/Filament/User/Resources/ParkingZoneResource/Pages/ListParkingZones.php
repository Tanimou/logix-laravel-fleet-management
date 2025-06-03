<?php

namespace App\Filament\User\Resources\ParkingZoneResource\Pages;

use App\Filament\User\Resources\ParkingZoneResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListParkingZones extends ListRecords
{
    protected static string $resource = ParkingZoneResource::class;

    protected static ?string $title = 'Zones de Stationnement';

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Nouvelle Zone de Stationnement')
                ->icon('heroicon-o-plus'),
        ];
    }
}
