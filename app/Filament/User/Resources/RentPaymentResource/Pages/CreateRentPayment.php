<?php

namespace App\Filament\User\Resources\RentPaymentResource\Pages;

use App\Filament\User\Resources\RentPaymentResource;
use App\Models\LeasingContract;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;

class CreateRentPayment extends CreateRecord
{
    protected static string $resource = RentPaymentResource::class;
    
    protected function afterCreate(): void
    {
        // Send success notification
        Notification::make()
            ->title('Paiement de loyer créé avec succès')
            ->success()
            ->send();
    }
    
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Auto-set status based on payment amount
        if ($data['amount_paid'] >= $data['amount_due']) {
            $data['status'] = 'paid';
            $data['paid_at'] = now();
        } elseif ($data['amount_paid'] > 0) {
            $data['status'] = 'partially_paid';
        } else {
            $data['status'] = 'unpaid';
        }
        
        return $data;
    }
}
