<?php

namespace App\Filament\User\Resources\WorkingZoneResource\Pages;

use App\Filament\User\Resources\WorkingZoneResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListWorkingZones extends ListRecords
{
    protected static string $resource = WorkingZoneResource::class;

    protected static ?string $title = 'Zones de Travail';

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Nouvelle Zone de Travail')
                ->icon('heroicon-o-plus'),
        ];
    }
}
