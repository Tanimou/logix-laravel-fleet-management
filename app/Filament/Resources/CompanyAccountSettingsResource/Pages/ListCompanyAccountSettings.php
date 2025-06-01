<?php

namespace App\Filament\Resources\CompanyAccountSettingsResource\Pages;

use App\Filament\Resources\CompanyAccountSettingsResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCompanyAccountSettings extends ListRecords
{
    protected static string $resource = CompanyAccountSettingsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
