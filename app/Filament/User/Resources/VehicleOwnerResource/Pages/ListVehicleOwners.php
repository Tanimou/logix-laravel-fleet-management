<?php
// filepath: /home/digidev/Bureau/logix_laravel/logixlaravel/app/Filament/Resources/VehicleOwnerResource/Pages/ListVehicleOwners.php

namespace App\Filament\User\Resources\VehicleOwnerResource\Pages;

use App\Filament\User\Resources\VehicleOwnerResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListVehicleOwners extends ListRecords
{
    protected static string $resource = VehicleOwnerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}