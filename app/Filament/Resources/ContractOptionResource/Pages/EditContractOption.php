<?php

namespace App\Filament\Resources\ContractOptionResource\Pages;

use App\Filament\Resources\ContractOptionResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditContractOption extends EditRecord
{
    protected static string $resource = ContractOptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
