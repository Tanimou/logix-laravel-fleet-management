<?php

namespace App\Filament\User\Resources\MaintenanceOperationsResource\Pages;

use App\Filament\User\Resources\MaintenanceOperationsResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditMaintenanceOperations extends EditRecord
{
    protected static string $resource = MaintenanceOperationsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
