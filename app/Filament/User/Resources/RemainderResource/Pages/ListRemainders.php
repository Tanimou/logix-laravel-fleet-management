<?php

namespace App\Filament\User\Resources\RemainderResource\Pages;

use App\Filament\User\Resources\RemainderResource;
use Filament\Resources\Pages\ListRecords;

class ListRemainders extends ListRecords
{
    protected static string $resource = RemainderResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            \App\Filament\User\Widgets\RemaindersTotalWidget::class,
        ];
    }

    protected function getActions(): array
    {
        return [];
    }
}
