<?php

namespace App\Filament\User\Resources\VehicleResource\Pages;

use App\Filament\User\Resources\VehicleResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Facades\Auth;
use App\Models\Profile;
use Illuminate\Support\Facades\Log;
use App\Services\QRCodeService;

class CreateVehicle extends CreateRecord
{
    protected static string $resource = VehicleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Get the company_account_id from the authenticated user
        $user = Auth::user();
        $data['company_account_id'] = $user->company_account_id;
        $data["plate_number"] = $data["plate_number"] ?? $data["temporary_plate_number"];
        $data["temporary_plate_number"] = $data["temporary_plate_number"] ?? ""; // Clear temporary plate number if set
        // Generate QR code content
        $qrCodeService = new QRCodeService();
        
        // Set default status and active state
        $data['status'] = 'Disponible';
        $data['is_active'] = true;
        $data['created_at'] = now();
        $qrPath = $qrCodeService->generateQrCode($data, $data["plate_number"], "public");
        if ($qrPath) {
            $data['qr_code'] = $qrPath; // Store the path to the QR code image
        } else {
            Log::error('Failed to generate QR code for vehicle', [
                'plate_number' => $data['plate_number'],
                'user_id' => $user->id
            ]);
        }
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