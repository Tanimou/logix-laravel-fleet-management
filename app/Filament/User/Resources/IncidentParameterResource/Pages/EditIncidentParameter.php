<?php

namespace App\Filament\User\Resources\IncidentParameterResource\Pages;

use App\Filament\User\Resources\IncidentParameterResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditIncidentParameter extends EditRecord
{
    protected static string $resource = IncidentParameterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Remove delete action for settings
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
