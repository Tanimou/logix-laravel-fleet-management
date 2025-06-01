<?php

namespace App\Filament\User\Resources\ReparationResource\Pages;

use App\Filament\User\Resources\ReparationResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListReparations extends ListRecords
{
    protected static string $resource = ReparationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}