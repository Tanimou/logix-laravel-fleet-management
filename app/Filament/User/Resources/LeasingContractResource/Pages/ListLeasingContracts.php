<?php

namespace App\Filament\User\Resources\LeasingContractResource\Pages;

use App\Filament\User\Resources\LeasingContractResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListLeasingContracts extends ListRecords
{
    protected static string $resource = LeasingContractResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
