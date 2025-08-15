<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\MaintenanceResource\Pages;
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
use Carbon\Carbon;
use Filament\Tables\Filters\Filter;

class MaintenanceResource extends Resource
{
    protected static ?string $model = VehicleMaintenance::class;

    protected static ?string $navigationIcon = 'heroicon-o-cog';
    protected static ?string $navigationGroup = 'Gestion des maintenances';
    protected static ?string $navigationLabel = 'Maintenances';
    protected static ?int $navigationSort = 1;
        public static function getPluralModelLabel(): string
    {
        return 'Maintenances';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Hidden::make('maintenance_type')
                ->default('Maintenance'),

            Section::make('Maintenance Information')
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
                            DatePicker::make('maintenance_start_date_probable')
                            ->label('Date de début probable')
                            ->required(),

                            DatePicker::make('maintenance_start_date')
                                ->label('Date de début'),

                        ]),

                    Grid::make(2)
                        ->schema([
                            DatePicker::make('maintenance_end_date_probable')
                            ->label('Date de fin probable')
                            ->required(),

                            DatePicker::make('maintenance_end_date')
                                ->label('Date de fin'),
                                

                        ]),



                    Select::make('motif')
                        ->label('Opération de maintenance')
                        ->options(function () {
                            return \App\Models\MaintenanceOperations::query()
                                ->pluck('name', 'id')
                                ->toArray();
                        })
                        ->searchable()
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
                        ->directory('maintenance-files'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('vehicle.plate_number')
                    ->label('Véhicule')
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
            'index' => Pages\ListMaintenances::route('/'),
            'create' => Pages\CreateMaintenance::route('/create'),
            'edit' => Pages\EditMaintenance::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('maintenance_type', 'Maintenance')
            ->whereHas('vehicle', function ($query) {
                $query->where('company_account_id', Auth::user()->company_account_id)
                    ->where('vehicle_category', Auth::user()->companyAccount->company->vehicle_category ?? null);

            });
    }
}