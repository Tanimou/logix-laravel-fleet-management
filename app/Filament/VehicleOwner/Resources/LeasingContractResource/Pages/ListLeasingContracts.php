<?php

namespace App\Filament\VehicleOwner\Resources\LeasingContractResource\Pages;

use App\Filament\VehicleOwner\Resources\LeasingContractResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListLeasingContracts extends ListRecords
{
    protected static string $resource = LeasingContractResource::class;

    protected function getHeaderActions(): array
    {
        return [
        ];
    }
}
