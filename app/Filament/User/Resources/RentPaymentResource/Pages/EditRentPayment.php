<?php

namespace App\Filament\User\Resources\RentPaymentResource\Pages;

use App\Filament\User\Resources\RentPaymentResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;

class EditRentPayment extends EditRecord
{
    protected static string $resource = RentPaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
            Actions\ViewAction::make(),
        ];
    }
    
    protected function afterSave(): void
    {
        // Send success notification
        Notification::make()
            ->title('Paiement de loyer mis à jour avec succès')
            ->success()
            ->send();
            
        // If payment is now fully paid, cancel any pending reminders
        if ($this->record->status === 'paid') {
            $this->record->reminder_sent_at = null;
            $this->record->paid_at = now();
            $this->record->save();
        }
        if ($this->record->status === 'partially_paid') {
            $this->record->paid_at = now();
            $this->record->save();
        }
    }
}
