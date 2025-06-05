<?php

namespace App\Filament\User\Widgets;

use Filament\Widgets\TableWidget as BaseWidget;
use App\Models\VehicleGpsData;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class LatestVehicleGpsDataWidget extends BaseWidget
{
    protected static ?string $heading = 'Dernières données GPS des véhicules';
    protected int|string|array $columnSpan = 'full';


    protected function getTableQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $user = Auth::user();
        
        // Use a join instead of the relationship
        $query = VehicleGpsData::query()
            ->select('vehiclegpsdata.*', 'vehicle.plate_number')
            ->join('vehicle', 'vehiclegpsdata.vehicle', '=', 'vehicle.id')
            ->orderByDesc('vehiclegpsdata.created_at');

        if ($user && $user->company_account_id) {
            $query->where('vehicle.company_account_id', $user->company_account_id);
        }

        // Optionally, filter for the last 24 hours
        $query->where('vehiclegpsdata.created_at', '>=', Carbon::now()->subDay());

        return $query;
    }
    protected function getTableColumns(): array
    {
        return [
            \Filament\Tables\Columns\TextColumn::make('vehicle.plate_number')->label('Immatriculation'),
            \Filament\Tables\Columns\TextColumn::make('speed')->label('Vitesse'),
            \Filament\Tables\Columns\TextColumn::make('odometer')->label('Kilométrage'),
            \Filament\Tables\Columns\TextColumn::make('location')->label('Localisation'),
            \Filament\Tables\Columns\TextColumn::make('latitude')->label('Latitude'),
            \Filament\Tables\Columns\TextColumn::make('longitude')->label('Longitude'),
            \Filament\Tables\Columns\TextColumn::make('created_at')->label('Dernière Mise à Jour')->dateTime('d/m/Y H:i'),
        ];
    }
}