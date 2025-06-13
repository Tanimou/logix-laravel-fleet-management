<?php

namespace App\Filament\User\Resources\InsuranceRenewalRequestResource\Pages;

use App\Filament\User\Resources\InsuranceRenewalRequestResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions;

class ListInsuranceRenewalRequests extends ListRecords
{
    protected static string $resource = InsuranceRenewalRequestResource::class;

    // Disable creation of new records
    protected function getHeaderActions(): array
    {
        return [];
    }
}
