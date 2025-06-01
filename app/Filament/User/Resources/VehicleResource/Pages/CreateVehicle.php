<?php

namespace App\Filament\User\Resources\VehicleResource\Pages;

use App\Filament\User\Resources\VehicleResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Facades\Auth;
use App\Models\Profile;
use Illuminate\Support\Facades\Log;

class CreateVehicle extends CreateRecord
{
    protected static string $resource = VehicleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Get the company_account_id from the authenticated user
        $user = Auth::user();
        $data['company_account_id'] = $user->company_account_id;
        
        // Generate QR code content
        $qrContent = 'Vehicle Plate: ' . $data['plate_number'];

        // Generate the QR image
        $qrImage = QrCode::format('png')->size(300)->generate($qrContent);

        // Create a unique filename
        $filename = 'qr-' . uniqid() . '.png';
        
        // Store the file in public disk
        Storage::disk('public')->put($filename, $qrImage);

        // Store the filename in the database
        $data['qr_code'] = $filename;
        
        // Set default status and active state
        $data['status'] = 'Disponible';
        $data['is_active'] = true;
        $data['created_at'] = now();
        
        return $data;
    }
    
    protected function afterCreate(): void
    {
        // Get the newly created vehicle
        $vehicle = $this->record;
        
        // Get the authenticated user
        $user = Auth::user();
        
        // If the user has a profile, add this vehicle to their profile's vehicles list
        if ($user && $user->profile_id) {
            try {
                $profile = Profile::find($user->profile_id);
                
                if ($profile) {
                    // Get current vehicles array (or empty array if null)
                    $currentVehicles = $profile->vehicles ?? [];
                    
                    // Add the new vehicle ID if it's not already in the list
                    if (!in_array($vehicle->id, $currentVehicles)) {
                        $currentVehicles[] = $vehicle->id;
                        $profile->vehicles = $currentVehicles;
                        $profile->save();
                        
                        Log::info('Vehicle added to user profile', [
                            'user_id' => $user->id,
                            'profile_id' => $profile->id,
                            'vehicle_id' => $vehicle->id
                        ]);
                    }
                }
            } catch (\Exception $e) {
                Log::error('Failed to add vehicle to profile', [
                    'error' => $e->getMessage(),
                    'user_id' => $user->id,
                    'vehicle_id' => $vehicle->id
                ]);
            }
        }
    }
    
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}