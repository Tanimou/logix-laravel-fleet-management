<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\ReparationResource\Pages;
use App\Models\VehicleMaintenance;
use App\Models\Vehicle;
use App\Models\Garage;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Grid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ReparationResource extends Resource
{
    protected static ?string $model = VehicleMaintenance::class;

    protected static ?string $navigationIcon = 'heroicon-o-wrench';
    protected static ?string $navigationGroup = 'Gestion des maintenances';
    protected static ?string $navigationLabel = 'Reparations';
    protected static ?int $navigationSort = 3;
    public static function getPluralModelLabel(): string
    {
        return 'Reparations';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Hidden::make('maintenance_type')
                ->default('Reparation'),

            Section::make('Reparation Information')
                ->schema([
                    Grid::make(2)
                        ->schema([
                            Select::make('vehicle_id')
                                ->label('Vehicule')
                                ->options(function () {
                                    $user = Auth::user();
                                    $query = Vehicle::query()
                                        ->where('company_account_id', $user->company_account_id);

                                    // If not a super user, only show vehicles assigned to the user's profile
                                    if (!$user->is_super_user) {
                                        $profileVehicles = $user->profile?->vehicles ?? [];
                                        $query->whereIn('id', $profileVehicles);
                                    }

                                    return $query->pluck('plate_number', 'id');
                                })
                                ->searchable()
                                ->required(),

                            Select::make('maintenance_garage')
                                ->label('Garage')
                                ->options(function () {
                                    return Garage::query()
                                        ->where('company_account_id', Auth::user()->company_account_id)
                                        ->pluck('name', 'id');
                                })
                                ->searchable()
                                ->required(),
                        ]),



                    Grid::make(2)
                        ->schema([
                            DatePicker::make('maintenance_start_date')
                                ->label('Date de début')
                                ->required(),

                            DatePicker::make('maintenance_end_date')
                                ->label('Date de fin')
                                ->required(),
                        ]),


                    TextInput::make('motif')
                        ->label('Motif')
                        ->required(),

                    Textarea::make('description')
                        ->label('Description')
                        ->rows(3),

                    TextInput::make('maintenance_cost')
                        ->label('Coût')
                        ->numeric(),

                    FileUpload::make('maintenance_file')
                        ->label('Pièces jointes')
                        ->multiple()
                        ->directory('reparation-files'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('vehicle.plate_number')
                    ->label('Vehicule')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('maintenanceGarage.name')
                    ->label('Garage')
                    ->searchable(),
                Tables\Columns\TextColumn::make('maintenance_start_date')
                    ->label('Date de début')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('maintenance_end_date')
                    ->label('Date de fin')
                    ->date(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'En attente' => 'warning',
                        'En cours' => 'info',
                        'Terminé' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('maintenance_cost')
                    ->label('Coût')
                    ->money('xof'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'En attente' => 'En attente',
                        'En cours' => 'En cours',
                        'Terminé' => 'Terminé',
                    ]),
                                    Tables\Filters\Filter::make('maintenance_start_date')
                    ->form([
                        DatePicker::make('maintenance_start_date')
                            ->label('Date de début'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['maintenance_start_date'],
                            fn (Builder $query, $date): Builder => $query->whereDate('maintenance_start_date', '=', $date),
                        );
                    }),
                Tables\Filters\Filter::make('maintenance_end_date')
                    ->form([
                        DatePicker::make('maintenance_end_date')
                            ->label('Date de fin'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['maintenance_end_date'],
                            fn (Builder $query, $date): Builder => $query->whereDate('maintenance_end_date', '=', $date),
                        );
                    }),

            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])

            ->defaultSort('maintenance_start_date', 'desc');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReparations::route('/'),
            'create' => Pages\CreateReparation::route('/create'),
            'edit' => Pages\EditReparation::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('maintenance_type', 'Reparation')
            ->whereHas('vehicle', function ($query) {
                $query->where('company_account_id', Auth::user()->company_account_id)
                    ->where('vehicle_category', Auth::user()->companyAccount->company->vehicle_category ?? null);

            });
    }
}