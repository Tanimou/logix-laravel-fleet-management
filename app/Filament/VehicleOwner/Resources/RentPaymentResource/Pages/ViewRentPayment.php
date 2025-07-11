<?php

namespace App\Filament\VehicleOwner\Resources\RentPaymentResource\Pages;

use App\Filament\VehicleOwner\Resources\RentPaymentResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewRentPayment extends ViewRecord
{
    protected static string $resource = RentPaymentResource::class;

    public function getTitle(): string
    {
        $record = $this->getRecord();
        return 'Paiement du ' . $record->due_date->format('d/m/Y');
    }

    public function getHeading(): string
    {
        $record = $this->getRecord();
        return 'Détails du paiement - ' . $record->leasingContract->title;
    }

    public function getSubheading(): ?string
    {
        $record = $this->getRecord();
        $statusMap = [
            'paid' => 'Payé',
            'partially_paid' => 'Partiellement payé',
            'unpaid' => 'Non payé',
        ];
        
        $status = $statusMap[$record->status] ?? $record->status;
        return "Statut: {$status} | Échéance: {$record->due_date->format('d/m/Y')}";
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back')
                ->label('Retour à la liste')
                ->url($this->getResource()::getUrl('index'))
                ->icon('heroicon-o-arrow-left')
                ->color('gray'),
                
            Actions\Action::make('download_attachments')
                ->label('Télécharger justificatifs')
                ->icon('heroicon-o-document-arrow-down')
                ->color('info')
                ->visible(fn () => !empty($this->getRecord()->attachments))
                ->action(function () {
                    // This will be handled by frontend JS or a download route
                    $this->notify('success', 'Documents disponibles au téléchargement');
                }),
        ];
    }
}
