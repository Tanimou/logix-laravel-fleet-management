<?php

namespace App\Filament\User\Resources\VehicleContractResource\Pages;

use App\Filament\User\Resources\VehicleContractResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

class ListVehicleContracts extends ListRecords
{
    protected static string $resource = VehicleContractResource::class;

    protected function getHeaderActions(): array
    {
        $user = Auth::user();
        
        // Check if user is super user
        if ($user->is_super_user) {
            return [
                Actions\CreateAction::make(),
            ];
        }
        
        // Check if user has admin permission in their profile
        if ($user->profile && $user->profile->permissions) {
            foreach ($user->profile->permissions as $permission) {
                if (($permission['permission'] ?? '') === 'admin') {
                    return [
                        Actions\CreateAction::make(),
                    ];
                }
            }
        }
        
        return [];
    }
}