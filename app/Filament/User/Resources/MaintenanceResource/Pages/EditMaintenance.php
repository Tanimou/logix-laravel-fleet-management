<?php

namespace App\Filament\User\Resources\MaintenanceResource\Pages;

use App\Filament\User\Resources\MaintenanceResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Carbon\Carbon;
use App\Models\Vehicle;

class EditMaintenance extends EditRecord
{
    protected static string $resource = MaintenanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
    
    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Update status based on dates
        $today = Carbon::today();
        $startDate = Carbon::parse($data['maintenance_start_date']);
        $endDate = Carbon::parse($data['maintenance_end_date']);
        
        if ($startDate->gt($today)) {
            $data['status'] = 'En attente';
        } elseif ($today->between($startDate, $endDate)) {
            $data['status'] = 'En cours';
                        // Update vehicle status to "En maintenance" if maintenance is starting now
                        if (isset($data['vehicle_id'])) {
                            Vehicle::where('id', $data['vehicle_id'])
                                ->update(['status' => 'En maintenance']);
                        }
            
        } else {
            $data['status'] = 'Terminé';
                        // Update vehicle status to "Disponible" if maintenance is starting now
                        if (isset($data['vehicle_id'])) {
                            Vehicle::where('id', $data['vehicle_id'])
                                ->update(['status' => 'Disponible']);
                        }
            
        }
        
        return $data;
    }
    
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}