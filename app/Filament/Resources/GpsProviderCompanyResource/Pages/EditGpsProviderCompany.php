<?php

namespace App\Filament\Resources\GpsProviderCompanyResource\Pages;

use App\Filament\Resources\GpsProviderCompanyResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditGpsProviderCompany extends EditRecord
{
    protected static string $resource = GpsProviderCompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
