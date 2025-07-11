<?php

namespace App\Filament\VehicleOwner\Resources\VehicleResource\Pages;

use App\Filament\VehicleOwner\Resources\VehicleResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewVehicle extends ViewRecord
{
    protected static string $resource = VehicleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // No edit action since editing is disabled
        ];
    }
    
    public function getTitle(): string
    {
        return 'Détails du véhicule';
    }
    
    public function getHeading(): string
    {
        return 'Détails du véhicule - ' . ($this->record->plate_number ?? 'N/A');
    }
    
    public function getSubheading(): ?string
    {
        return 'Informations détaillées du véhicule';
    }
}
