<?php

namespace App\Filament\VehicleOwner\Resources;

use App\Filament\VehicleOwner\Resources\VehicleResource\Pages;
use App\Models\Vehicle;
use App\Models\LeasingContract;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class VehicleResource extends Resource
{
    protected static ?string $model = Vehicle::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationLabel = 'Mes véhicules';

    protected static ?string $navigationGroup = 'Gestion des véhicules';

    protected static ?string $modelLabel = 'Véhicule';

    protected static ?string $pluralModelLabel = 'Véhicules';

    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false; // No creation allowed
    }

    public static function canEdit($record): bool
    {
        return false; // No editing allowed
    }

    public static function canDelete($record): bool
    {
        return false; // No deletion allowed
    }

    public static function canDeleteAny(): bool
    {
        return false; // No bulk deletion allowed
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // This form will only be used for viewing, as editing is disabled
                Forms\Components\Section::make('Informations du véhicule')
                    ->schema([
                        Forms\Components\TextInput::make('plate_number')
                            ->label('Numéro de plaque')
                            ->disabled(),
                            
                        Forms\Components\TextInput::make('temporary_plate_number')
                            ->label('Plaque temporaire')
                            ->disabled(),
                            
                        Forms\Components\TextInput::make('vin_number')
                            ->label('Numéro VIN')
                            ->disabled(),
                            
                        Forms\Components\TextInput::make('engine_type')
                            ->label('Type de moteur')
                            ->disabled(),
                    ]),
                    
                Forms\Components\Section::make('Marque et modèle')
                    ->schema([
                        Forms\Components\TextInput::make('vehicleBrand.name')
                            ->label('Marque')
                            ->disabled(),
                            
                        Forms\Components\TextInput::make('vehicleModel.name')
                            ->label('Modèle')
                            ->disabled(),
                            
                        Forms\Components\TextInput::make('vehicleType.name')
                            ->label('Type')
                            ->disabled(),
                    ]),
                    
                Forms\Components\Section::make('Statut')
                    ->schema([
                        Forms\Components\TextInput::make('status')
                            ->label('Statut')
                            ->disabled(),
                            
                        Forms\Components\TextInput::make('vehicle_state')
                            ->label('État du véhicule')
                            ->disabled(),
                            
                        Forms\Components\Toggle::make('is_active')
                            ->label('Actif')
                            ->disabled(),
                    ]),
                    
                Forms\Components\Section::make('Contrat de location')
                    ->schema([
                        Forms\Components\TextInput::make('leasingContract.title')
                            ->label('Titre du contrat')
                            ->disabled(),
                            
                        Forms\Components\DatePicker::make('leasingContract.start_date')
                            ->label('Date de début')
                            ->disabled(),
                            
                        Forms\Components\DatePicker::make('leasingContract.end_date')
                            ->label('Date de fin')
                            ->disabled(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('plate_number')
                    ->label('Numéro de plaque')
                    ->searchable()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('vehicleBrand.name')
                    ->label('Marque')
                    ->searchable()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('vehicleModel.name')
                    ->label('Modèle')
                    ->searchable()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('vehicleType.name')
                    ->label('Type')
                    ->searchable()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('leasingContract.title')
                    ->label('Contrat')
                    ->searchable()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('leasingContract.start_date')
                    ->label('Début contrat')
                    ->date('d/m/Y')
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('leasingContract.end_date')
                    ->label('Fin contrat')
                    ->date('d/m/Y')
                    ->sortable(),
                    
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Actif')
                    ->boolean()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->colors([
                        'success' => 'actif',
                        'warning' => 'maintenance',
                        'danger' => 'inactif',
                    ])
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('vehicleBrand.name')
                    ->label('Marque')
                    ->relationship('vehicleBrand', 'name')
                    ->searchable(),
                    
                Tables\Filters\SelectFilter::make('status')
                    ->label('Statut')
                    ->options([
                        'actif' => 'Actif',
                        'maintenance' => 'En maintenance',
                        'inactif' => 'Inactif',
                    ]),
                    
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Véhicule actif')
                    ->boolean(),
                    
                Tables\Filters\Filter::make('active_contract')
                    ->label('Contrat actif')
                    ->query(function (Builder $query): Builder {
                        return $query->whereHas('leasingContract', function (Builder $query) {
                            $now = Carbon::now();
                            $query->where('start_date', '<=', $now)
                                  ->where('end_date', '>=', $now);
                        });
                    })
                    ->default(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('Voir'),
            ])
            ->bulkActions([
                // No bulk actions for read-only resource
            ])
            ->defaultSort('plate_number', 'asc')
            ->striped();
    }

    public static function getEloquentQuery(): Builder
    {
        // Only show vehicles for the authenticated vehicle owner's active contracts
        $user = Auth::guard('vehicleowner')->user();
        
        if (!$user) {
            return parent::getEloquentQuery()->whereRaw('1 = 0'); // Return empty query if no user
        }
        
        return parent::getEloquentQuery()
            ->whereHas('leasingContract', function (Builder $query) use ($user) {
                $now = Carbon::now();
                $query->where('vehicle_owner_id', $user->id)
                      ->where('start_date', '<=', $now)
                      ->where('end_date', '>=', $now); // Only active contracts
            })
            ->with([
                'vehicleBrand',
                'vehicleModel', 
                'vehicleType',
                'leasingContract'
            ]); // Eager load to prevent N+1 queries
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVehicles::route('/'),
            'view' => Pages\ViewVehicle::route('/{record}'),
        ];
    }
}
