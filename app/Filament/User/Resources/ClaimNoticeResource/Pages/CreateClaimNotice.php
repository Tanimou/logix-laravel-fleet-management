<?php

namespace App\Filament\User\Resources\ClaimNoticeResource\Pages;

use App\Filament\User\Resources\ClaimNoticeResource;
use App\Models\ClaimNotice;
use App\Services\LoggingService;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class CreateClaimNotice extends CreateRecord
{
    protected static string $resource = ClaimNoticeResource::class;
    
    public function getTitle(): string
    {
        return 'Déclarer un sinistre';
    }

    protected function handleRecordCreation(array $data): Model
    {
        // Add company_account_id to the data
        $data['company_account_id'] = Auth::user()->company_account_id;
        
        // Create the record
        $record = static::getModel()::create($data);

        // Log the action
        LoggingService::logAction(
            Auth::user(),
            "Creation",
            Auth::user()->company_account_id,
            "User ".Auth::user()->full_name." created a claim notice for vehicle with ID ".$data['vehicle_id'],
            $record->id,
            "claim notice",
            [
                'before' => null,
                'after' => $record->toArray(),
            ]
        );

        // Send notification
        Notification::make()
            ->title('Sinistre déclaré avec succès')
            ->body('Le sinistre a été enregistré et sera traité dans les meilleurs délais.')
            ->success()
            ->send();

        return $record;
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Auto-set company_account_id from user if not set
        if (empty($data['company_account_id'])) {
            $data['company_account_id'] = Auth::user()->company_account_id;
        }
        
        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
