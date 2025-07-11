<?php

namespace App\Filament\VehicleOwner\Resources\VehicleResource\Pages;

use App\Filament\VehicleOwner\Resources\VehicleResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListVehicles extends ListRecords
{
    protected static string $resource = VehicleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // No create action since creation is disabled
        ];
    }
    
    public function getTitle(): string
    {
        return 'Mes véhicules';
    }
    
    public function getHeading(): string
    {
        return 'Mes véhicules';
    }
    
    public function getSubheading(): ?string
    {
        return 'Liste des véhicules associés à vos contrats de location actifs';
    }
}
