<?php

namespace App\Filament\Resources\ContractOptionResource\Pages;

use App\Filament\Resources\ContractOptionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListContractOptions extends ListRecords
{
    protected static string $resource = ContractOptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
