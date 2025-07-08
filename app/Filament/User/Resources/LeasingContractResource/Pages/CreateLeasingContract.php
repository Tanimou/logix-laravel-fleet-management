<?php

namespace App\Filament\User\Resources\LeasingContractResource\Pages;

use App\Filament\User\Resources\LeasingContractResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateLeasingContract extends CreateRecord
{
    protected static string $resource = LeasingContractResource::class;
        protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
