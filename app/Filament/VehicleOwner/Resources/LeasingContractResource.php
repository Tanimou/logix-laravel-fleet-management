<?php

namespace App\Filament\VehicleOwner\Resources;

use App\Filament\VehicleOwner\Resources\LeasingContractResource\Pages;
use App\Models\LeasingContract;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class LeasingContractResource extends Resource
{
    protected static ?string $model = LeasingContract::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationLabel = 'Mes Contrats';

    protected static ?string $navigationGroup = 'Gestion des contrats';

    protected static ?string $modelLabel = 'Contrat de Location';

    protected static ?string $pluralModelLabel = 'Contrats de Location';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informations du Contrat')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label('Titre du Contrat')
                            ->required()
                            ->maxLength(255),
                        
                        Forms\Components\Select::make('vehicle_ids')
                            ->label('Véhicules')
                            ->multiple()
                            ->options(function (?Model $record) {
                                $user = Auth::guard('vehicleowner')->user();
                                
                                // For viewing existing contracts, show the vehicles assigned to this contract
                                if ($record) {
                                    return $record->vehicles()
                                        ->get()
                                        ->mapWithKeys(function ($vehicle) {
                                            return [$vehicle->id => $vehicle->plate_number ?: $vehicle->temporary_plate_number ?: 'N/A'];
                                        });
                                }
                                
                                // For new contracts, show available vehicles
                                return \App\Models\Vehicle::whereHas('vehicleOwner', function ($query) use ($user) {
                                        $query->where('id', $user->id);
                                    })
                                    ->where(function ($query) {
                                        $query->whereNull('leasing_contract_id')
                                            ->orWhereHas('leasingContract', function ($contractQuery) {
                                                $contractQuery->where('end_date', '<', now());
                                            });
                                    })
                                    ->get()
                                    ->mapWithKeys(function ($vehicle) {
                                        return [$vehicle->id => $vehicle->plate_number ?: $vehicle->temporary_plate_number ?: 'N/A'];
                                    });
                            })
                            ->searchable()
                            ->preload()
                            ->required()
                            ->disabled(fn (\Filament\Forms\Get $get): bool => $get('start_date') !== null) // Disable in view mode
                            ->dehydrated(false),
                        
                        Forms\Components\DatePicker::make('start_date')
                            ->label('Date de Début')
                            ->required()
                            ->native(false),
                        
                        Forms\Components\DatePicker::make('end_date')
                            ->label('Date de Fin')
                            ->required()
                            ->native(false)
                            ->after('start_date'),
                    ])->columns(2),
                
                Forms\Components\Section::make('Détails Financiers')
                    ->schema([
                        Forms\Components\TextInput::make('monthly_amount')
                            ->label('Montant Mensuel (CFA)')
                            ->numeric()
                            ->prefix('CFA')
                            ->step(0.01)
                            ->disabled(fn (\Filament\Forms\Get $get): bool => $get('start_date') !== null), // Disable in view mode
                        
                        Forms\Components\Select::make('payment_frequency')
                            ->label('Fréquence de Paiement')
                            ->options([
                                'monthly' => 'Mensuel',
                                'quarterly' => 'Trimestriel',
                                'annually' => 'Annuel', // Changed to match the periodicity options in the contract
                                'daily' => 'Journalier',
                            ])
                            ->disabled(fn (\Filament\Forms\Get $get): bool => $get('start_date') !== null), // Disable in view mode
                    ])->columns(2),
                
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Titre')
                    ->searchable()
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('vehicles_count')
                    ->label('Véhicules')
                    ->counts('vehicles')
                    ->badge()
                    ->color('success'),
                
                Tables\Columns\TextColumn::make('start_date')
                    ->label('Date de Début')
                    ->date('d/m/Y')
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('end_date')
                    ->label('Date de Fin')
                    ->date('d/m/Y')
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->getStateUsing(function ($record) {
                        $now = Carbon::now();
                        if ($record->start_date > $now) {
                            return 'À venir';
                        } elseif ($record->end_date < $now) {
                            return 'Terminé';
                        } else {
                            return 'Actif';
                        }
                    })
                    ->colors([
                        'success' => 'Actif',
                        'warning' => 'À venir',
                        'danger' => 'Terminé',
                    ]),
                
                Tables\Columns\TextColumn::make('monthly_amount')
                    ->label('Montant Mensuel')
                    ->money('XOF')
                    ->getStateUsing(function ($record) {
                        // Get the financial amount based on the contract options
                        if (isset($record->options) && is_array($record->options)) {
                            if (isset($record->options['fixed_rent_amount'])) {
                                return $record->options['fixed_rent_amount'];
                            } elseif (isset($record->fixed_rent_amount)) {
                                return $record->fixed_rent_amount;
                            } elseif (isset($record->options['minimum_guaranteed_rent'])) {
                                return $record->options['minimum_guaranteed_rent'];
                            }
                        }
                        return null;
                    })
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Statut')
                    ->options([
                        'active' => 'Actif',
                        'upcoming' => 'À venir',
                        'expired' => 'Terminé',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $now = Carbon::now();
                        
                        return match ($data['value']) {
                            'active' => $query->where('start_date', '<=', $now)
                                            ->where('end_date', '>=', $now),
                            'upcoming' => $query->where('start_date', '>', $now),
                            'expired' => $query->where('end_date', '<', $now),
                            default => $query,
                        };
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('view_vehicles')
                    ->label('Voir mes véhicules')
                    ->icon('heroicon-o-truck')
                    ->color('info')
                    ->modalHeading(fn ($record) => 'Mes véhicules dans: ' . $record->title)
                    ->modalContent(fn ($record) => view('filament.vehicleowner.modals.contract-vehicles', ['contract' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Fermer'),
            ])

            ->defaultSort('start_date', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        // Only show contracts for the authenticated vehicle owner
        return parent::getEloquentQuery()
            ->where('vehicle_owner_id', Auth::guard('vehicleowner')->id())
            ->withCount('vehicles');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLeasingContracts::route('/'),
            'view' => Pages\ViewLeasingContract::route('/{record}'),
        ];
    }
}
