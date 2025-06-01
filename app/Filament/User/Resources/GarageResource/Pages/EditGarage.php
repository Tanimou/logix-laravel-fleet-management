<?php

namespace App\Filament\User\Resources\GarageResource\Pages;

use App\Filament\User\Resources\GarageResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditGarage extends EditRecord
{
    protected static string $resource = GarageResource::class;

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