<?php

namespace App\Filament\User\Resources\DriverPaymentResource\Pages;

use App\Filament\User\Resources\DriverPaymentResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions;

class ListDriverPayments extends ListRecords
{
    protected static string $resource = DriverPaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
