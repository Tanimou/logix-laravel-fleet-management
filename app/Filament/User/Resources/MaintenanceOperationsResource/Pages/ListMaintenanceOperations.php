<?php

namespace App\Filament\User\Resources\MaintenanceOperationsResource\Pages;

use App\Filament\User\Resources\MaintenanceOperationsResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListMaintenanceOperations extends ListRecords
{
    protected static string $resource = MaintenanceOperationsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
