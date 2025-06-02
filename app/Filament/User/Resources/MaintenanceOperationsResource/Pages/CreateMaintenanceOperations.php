<?php

namespace App\Filament\User\Resources\MaintenanceOperationsResource\Pages;

use App\Filament\User\Resources\MaintenanceOperationsResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateMaintenanceOperations extends CreateRecord
{
    protected static string $resource = MaintenanceOperationsResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
