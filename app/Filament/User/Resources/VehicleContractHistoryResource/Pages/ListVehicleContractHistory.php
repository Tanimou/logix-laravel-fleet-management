<?php

namespace App\Filament\User\Resources\VehicleContractHistoryResource\Pages;

use App\Filament\User\Resources\VehicleContractHistoryResource;
use Filament\Resources\Pages\ListRecords;

class ListVehicleContractHistory extends ListRecords
{
    protected static string $resource = VehicleContractHistoryResource::class;

    // No creation action - this is a read-only resource
    protected function getHeaderActions(): array
    {
        return [];
    }
}