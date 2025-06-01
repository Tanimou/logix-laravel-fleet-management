<?php

namespace App\Filament\User\Resources\VehicleAssignmentResource\Pages;

use App\Filament\User\Resources\VehicleAssignmentResource;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

class ListVehicleAssignments extends ListRecords
{
    protected static string $resource = VehicleAssignmentResource::class;

    // No header actions since we don't want to create new profiles from here
    protected function getHeaderActions(): array
    {
        return [];
    }
}