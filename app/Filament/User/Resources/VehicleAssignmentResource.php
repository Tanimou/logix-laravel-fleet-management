<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\VehicleAssignmentResource\Pages;
use App\Models\Profile;
use App\Models\Vehicle;
use App\Services\LoggingService;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Actions\Action;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Facades\Log;


class VehicleAssignmentResource extends Resource
{
    protected static ?string $model = Profile::class;

    protected static ?string $navigationIcon = 'heroicon-o-key';
    protected static ?string $navigationGroup = 'Gestion de flotte';
    protected static ?string $navigationLabel = 'Affectation de véhicules';
    protected static ?int $navigationSort = 50;
    public static function getPluralModelLabel(): string
    {
        return 'Affectation de véhicules';
    }
    // Set this resource to be edit-only (no creation or deletion)
    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            // The form is intentionally left empty as we're handling vehicle assignment
            // through a custom action instead of the default form
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('profile_name')
                    ->label('Nom du Profil')
                    ->searchable()
                    ->sortable(),
                    
                TextColumn::make('vehicle_count')
                    ->label('Nombre de Véhicules')
                    ->getStateUsing(function (Profile $record) {
                        return is_array($record->vehicles) ? count($record->vehicles) : 0;
                    })
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        return $query->orderByRaw('JSON_LENGTH(vehicles) ' . $direction);
                    }),
            ])
            ->filters([
                // No filters needed for this simple view
            ])
            ->actions([
                Action::make('view_vehicles')
                    ->label('Voir les Véhicules')
                    ->icon('heroicon-o-truck')
                    ->color('info')
                    ->modalHeading(fn (Profile $record) => "Véhicules assignés à : {$record->profile_name}")
                    ->modalWidth('3xl')
                    ->modalContent(function (Profile $record) {
                        if (!is_array($record->vehicles) || empty($record->vehicles)) {
                            return new HtmlString('<div class="p-4 rounded-md bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300">Aucun véhicule assigné à ce profil.</div>');
                        }
                        
                        $vehicles = Vehicle::whereIn('id', $record->vehicles)->get();
                        Log::info('Véhicules assignés au profil', ['profile_id' => $record->id, 'vehicles' => $vehicles]);
                        $html = '<div class="space-y-2">';
                        foreach ($vehicles as $vehicle) {
                            $plateNumber = $vehicle->plate_number === 'PNP' 
                                ? $vehicle->temporary_plate_number 
                                : $vehicle->plate_number;
                                
                            $html .= '<div class="p-3 rounded-lg flex justify-between items-center bg-gray-100 dark:bg-gray-700">';
                            $html .= '<div class="flex items-center">';
                            $html .= '<div class="text-primary-600 dark:text-primary-400 mr-2"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="h-5 w-5 fill-current"><path d="M8.965 18a3.5 3.5 0 01-6.93 0H1V6a1 1 0 011-1h5.001c.304 0 .591.138.782.375l2.419 3h10.798a1 1 0 011 1V18h-1.035a3.5 3.5 0 01-6.93 0H8.965zM4.5 16a2 2 0 100 4 2 2 0 000-4zm14 0a2 2 0 100 4 2 2 0 000-4z"/></svg></div>';
                            $html .= '<span class="text-gray-900 dark:text-gray-100 font-medium">' . htmlspecialchars($plateNumber) . '</span>';
                            $html .= '</div>';
                            
                            // Show vehicle type and brand if available
                            if ($vehicle->vehicleType || $vehicle->vehicleBrand) {
                                $html .= '<div class="text-sm text-gray-500 dark:text-gray-400">';
                                if ($vehicle->vehicleType) {
                                    $html .= htmlspecialchars($vehicle->vehicleType->name);
                                }
                                if ($vehicle->vehicleBrand) {
                                    $html .= $vehicle->vehicleType ? ' - ' : '';
                                    $html .= htmlspecialchars($vehicle->vehicleBrand->name);
                                }
                                $html .= '</div>';
                            }
                            
                            $html .= '</div>';
                        }
                        $html .= '</div>';
                        
                        return new HtmlString($html);
                    })
                    ->modalSubmitAction(false),
                    
                Tables\Actions\EditAction::make()
                    ->label('Assigner des véhicules')
                    ->modalHeading(fn (Profile $record) => "Assigner des véhicules à : {$record->profile_name}")
                    ->modalWidth('lg')
                    ->form([
                        \Filament\Forms\Components\Checkbox::make('select_all_vehicles')
                            ->label('Sélectionner tous les véhicules')
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set) {
                                // If checked, get all active vehicle IDs from company
                                if ($state) {
                                    $user = Auth::user();
                                    $companyAccountId = $user->company_account_id;
                                    
                                    // Get all vehicle IDs
                                    $allVehicleIds = Vehicle::where('company_account_id', $companyAccountId)
                                        ->where('is_active', true)
                                        ->pluck('id')
                                        ->toArray();
                                    
                                    // Set all vehicle IDs to selected
                                    $set('vehicles', $allVehicleIds);
                                } else {
                                    // If unchecked, clear selection
                                    $set('vehicles', []);
                                }
                            })
                            ->dehydrated(false), // Don't include in form data

                        \Filament\Forms\Components\Select::make('vehicles')
                            ->label('Vehicules')
                            ->options(function () {
                                // Get current user's company account
                                $user = Auth::user();
                                $companyAccountId = $user->company_account_id;
                                
                                // Get all active vehicles for this company
                                $vehicles = Vehicle::where('company_account_id', $companyAccountId)
                                    ->where('is_active', true)
                                    ->get();
                                
                                // Format options with plate numbers
                                $options = [];
                                foreach ($vehicles as $vehicle) {
                                    $plateNumber = $vehicle->plate_number === 'PNP' 
                                        ? $vehicle->temporary_plate_number 
                                        : $vehicle->plate_number;
                                    
                                    // Add additional info about vehicle type/brand if available
                                    $additionalInfo = '';
                                    if ($vehicle->vehicleBrand) {
                                        $additionalInfo .= ' - ' . $vehicle->vehicleBrand->name;
                                    }
                                    if ($vehicle->vehicleType) {
                                        $additionalInfo .= ' (' . $vehicle->vehicleType->name . ')';
                                    }
                                    
                                    $options[$vehicle->id] = $plateNumber . $additionalInfo;
                                }
                                
                                return $options;
                            })
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->required()
                            ->getOptionLabelsUsing(function ($values) {
                                // Get the vehicles with these IDs
                                $vehicles = Vehicle::whereIn('id', $values)->get();
                                $labels = [];
                                
                                // Map IDs to plate numbers
                                foreach ($vehicles as $vehicle) {
                                    $plateNumber = $vehicle->plate_number === 'PNP'
                                        ? $vehicle->temporary_plate_number
                                        : $vehicle->plate_number;
                                    
                                    $additionalInfo = '';
                                    if ($vehicle->vehicleBrand) {
                                        $additionalInfo .= ' - ' . $vehicle->vehicleBrand->name;
                                    }
                                    if ($vehicle->vehicleType) {
                                        $additionalInfo .= ' (' . $vehicle->vehicleType->name . ')';
                                    }
                                    
                                    $labels[$vehicle->id] = $plateNumber . $additionalInfo;
                                }
                                
                                return $labels;
                            }),
                    ])
                    ->using(function (Profile $record, array $data) {
                        // Store original vehicles for logging
                        $beforeVehicles = $record->vehicles ?? [];
                        
                        // Update assigned vehicles
                        $record->vehicles = $data['vehicles'];
                        $record->save();
                        
                        // Get plate numbers for logging
                        $beforeVehiclesDetails = Vehicle::whereIn('id', $beforeVehicles)->get()
                            ->map(function($v) {
                                return $v->plate_number === 'PNP' ? $v->temporary_plate_number : $v->plate_number;
                            })->toArray();
                            
                        $afterVehiclesDetails = Vehicle::whereIn('id', $data['vehicles'])->get()
                            ->map(function($v) {
                                return $v->plate_number === 'PNP' ? $v->temporary_plate_number : $v->plate_number;
                            })->toArray();
                        
                        // Log the action
                        $user = Auth::user();
                        LoggingService::logAction(
                            $user,
                            'update',
                            $user->company_account_id,
                            "Vehicles assigned to profile {$record->profile_name}",
                            $record->id,
                            'profile',
                            [
                                'before' => [
                                    'vehicles' => $beforeVehiclesDetails,
                                    'count' => count($beforeVehicles)
                                ],
                                'after' => [
                                    'vehicles' => $afterVehiclesDetails, 
                                    'count' => count($data['vehicles'])
                                ],
                            ]
                        );
                        
                        return $record;
                    })
                    ->visible(function (Profile $record) {
                        $user = Auth::user();
                        
                        // Super users can always edit
                        if ($user->is_super_user) {
                            return true;
                        }
                        
                        // Check if user has admin permission for vehicle module
                        if ($user->profile && $user->profile->permissions) {
                            foreach ($user->profile->permissions as $permission) {
                                if (($permission['module_code'] ?? '') === 'suivi_vehicles' && 
                                    ($permission['permission'] ?? '') === 'admin') {
                                    return true;
                                }
                            }
                        }
                        
                        return false;
                    }),
            ])
            ->bulkActions([
                // No bulk actions
            ]);
    }
    
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVehicleAssignments::route('/'),
            // Remove the edit route to force using modal editing
        ];
    }
    
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        
        // Only show profiles for the current company account
        $user = Auth::user();
        $query->where('company_account_id', $user->company_account_id);
        
        // Only show non-manager profiles
        $query->where('is_manager', false);
        
        return $query;
    }
}