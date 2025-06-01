<?php

namespace App\Filament\User\Resources\DriverAssignmentHistoryResource\Pages;

use App\Filament\User\Resources\DriverAssignmentHistoryResource;
use Filament\Resources\Pages\ListRecords;

class ListDriverAssignmentHistory extends ListRecords
{
    protected static string $resource = DriverAssignmentHistoryResource::class;

    // We don't include any header actions since this is read-only
    protected function getHeaderActions(): array
    {
        return [];
    }
}