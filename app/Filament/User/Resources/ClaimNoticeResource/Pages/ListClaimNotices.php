<?php

namespace App\Filament\User\Resources\ClaimNoticeResource\Pages;

use App\Filament\User\Resources\ClaimNoticeResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions;

class ListClaimNotices extends ListRecords
{
    protected static string $resource = ClaimNoticeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
