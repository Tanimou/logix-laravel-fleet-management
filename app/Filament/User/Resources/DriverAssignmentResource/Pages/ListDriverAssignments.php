<?php

namespace App\Filament\User\Resources\DriverAssignmentResource\Pages;

use App\Filament\User\Resources\DriverAssignmentResource;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

class ListDriverAssignments extends ListRecords
{
    protected static string $resource = DriverAssignmentResource::class;

    // No header actions since we don't want to create new users from here
    protected function getHeaderActions(): array
    {
        return [];
    }
}