<?php

namespace App\Filament\Resources\GpsProviderCompanyResource\Pages;

use App\Filament\Resources\GpsProviderCompanyResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListGpsProviderCompanies extends ListRecords
{
    protected static string $resource = GpsProviderCompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
