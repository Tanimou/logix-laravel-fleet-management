<?php

namespace App\Filament\User\Resources\ClaimNoticeResource\Pages;

use App\Filament\User\Resources\ClaimNoticeResource;
use App\Services\LoggingService;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class EditClaimNotice extends EditRecord
{
    protected static string $resource = ClaimNoticeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
    
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        // Store the original state for logging
        $before = $record->toArray();
        
        // Update the record
        $record->update($data);
        
        // Log the action
        LoggingService::logAction(
            Auth::user(),
            "update",
            Auth::user()->company_account_id,
            "User ".Auth::user()->full_name." updated claim notice for vehicle ".$record->vehicle->plate_number,
            $record->id,
            "ClaimNotice",
            [
                'before' => $before,
                'after' => $record->fresh()->toArray(),
            ]
        );

        return $record;
    }
}
