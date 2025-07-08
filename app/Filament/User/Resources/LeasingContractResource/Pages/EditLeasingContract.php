<?php

namespace App\Filament\User\Resources\LeasingContractResource\Pages;

use App\Filament\User\Resources\LeasingContractResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditLeasingContract extends EditRecord
{
    protected static string $resource = LeasingContractResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
        protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
