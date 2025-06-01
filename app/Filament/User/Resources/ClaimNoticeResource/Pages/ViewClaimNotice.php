<?php

namespace App\Filament\User\Resources\ClaimNoticeResource\Pages;

use App\Filament\User\Resources\ClaimNoticeResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewClaimNotice extends ViewRecord
{
    protected static string $resource = ClaimNoticeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
