<?php

namespace App\Filament\VehicleOwner\Resources\RentPaymentResource\Pages;

use App\Filament\VehicleOwner\Resources\RentPaymentResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListRentPayments extends ListRecords
{
    protected static string $resource = RentPaymentResource::class;

    public function getTitle(): string
    {
        return 'Historique de paiements';
    }

    public function getHeading(): string
    {
        return 'Historique des paiements de loyers';
    }

    public function getSubheading(): ?string
    {
        return 'Consultez l\'historique de tous vos paiements de loyers';
    }

    protected function getHeaderActions(): array
    {
        return [
            // No header actions since this is read-only
        ];
    }
}
