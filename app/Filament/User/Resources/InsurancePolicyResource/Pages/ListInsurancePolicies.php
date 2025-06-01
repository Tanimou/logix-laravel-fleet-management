<?php

namespace App\Filament\User\Resources\InsurancePolicyResource\Pages;

use App\Filament\User\Resources\InsurancePolicyResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInsurancePolicies extends ListRecords
{
    protected static string $resource = InsurancePolicyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
