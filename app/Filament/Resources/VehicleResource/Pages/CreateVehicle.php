<?php

// app/Filament/Resources/VehicleResource/Pages/CreateVehicle.php

namespace App\Filament\Resources\VehicleResource\Pages;

use App\Filament\Resources\VehicleResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode; // if using simple-qrcode

class CreateVehicle extends CreateRecord
{
    protected static string $resource = VehicleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // 1) We have $data for plate_number, etc.
        // 2) Generate the QR code content. For example, store the plate number in QR
        $qrContent = 'Vehicle Plate: '.$data['plate_number'];

        // 3) Generate the image (using your chosen library)
        // If using "simplesoftwareio/simple-qrcode":
        $qrImage = QrCode::format('png')->size(300)->generate($qrContent);

        // 4) Create a unique filename
        $filename = 'qr-' . uniqid() . '.png';
        // 5) Store the file in local disk (e.g. 'public' disk)
        Storage::disk('public')->put($filename, $qrImage);

        // 6) Store the path in $data['qr_code']
        // or if you want the full URL, do asset('storage/'.$filename)
        $data['qr_code'] = asset('storage/' . $filename);
        $data['status'] = 'Disponible'; // Set default status to active
        $data['created_at'] = now();
        $data['is_active'] = true;
        return $data;
    }
        protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
