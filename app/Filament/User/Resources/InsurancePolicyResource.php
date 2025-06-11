<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\InsurancePolicyResource\Pages;
use App\Models\InsurancePolicy;
use App\Models\InsurancePolicyVehicle;
use App\Models\Vehicle;
use App\Models\Branches;
use App\Models\Garantee;
use Filament\Forms;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class InsurancePolicyResource extends Resource
{
    protected static ?string $model = InsurancePolicy::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';
    protected static ?string $navigationGroup = 'Gestion d\'assurances';
    protected static ?string $navigationLabel = 'Assurances';
    protected static ?int $navigationSort = 1;
    public static function getPluralModelLabel(): string
    {
        return 'Polices d\'assurance';
    }
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Hidden::make('company_account_id')
                    ->default(fn () => Auth::user()->company_account_id),
                    
                Forms\Components\Tabs::make('Police d\'assurance')
                    ->tabs([
                        Forms\Components\Tabs\Tab::make('Informations générales')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        TextInput::make('name')
                                            ->label('Nom de l\'assuré')
                                            ->required()
                                            ->maxLength(255),

                                        TextInput::make('policy_number')
                                            ->label('Numéro de police')
                                            ->required()
                                            ->unique(ignorable: fn ($record) => $record)
                                            ->minLength(8)
                                            ->maxLength(255),
                                    ]),

                                Grid::make(2)
                                    ->schema([
                                        DatePicker::make('effective_date')
                                            ->label('Date d\'effet')
                                            ->required(),

                                        DatePicker::make('end_date')
                                            ->label('Date de fin')
                                            ->required()
                                            ->afterOrEqual('effective_date'),
                                    ]),

                                Grid::make(2)
                                    ->schema([
                                        TextInput::make('amount')
                                            ->label('Montant')
                                            ->required()
                                            ->numeric(),

                                        Select::make('garantee')
                                            ->label('Garantie')
                                            ->options(function() {
                                                return Garantee::pluck('name', 'id')->toArray();
                                            })
                                            ->required()
                                            ->preload(),
                                    ]),
                            ]),

                        Forms\Components\Tabs\Tab::make('Détails supplémentaires')
                            ->icon('heroicon-o-information-circle')
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        Select::make('branch')
                                            ->label('Branche')
                                            ->options(function() {
                                                return Branches::pluck('name', 'id')->toArray();
                                            })
                                            ->required()
                                            ->default(function () {
                                                $branch = Branches::where('name', 'AUTOMOBILE')->first();
                                                return $branch ? $branch->id : null;
                                            })
                                            ->afterStateHydrated(function ($component, $state, $record) {
                                                // If branch is empty but we're editing a record, try to load it from the record
                                                if (empty($state) && $record && $record->branch) {
                                                    $component->state($record->branch);
                                                } else if (empty($state)) {
                                                    // If still empty, try to set the AUTOMOBILE branch as default
                                                    $branch = Branches::where('name', 'AUTOMOBILE')->first();
                                                    if ($branch) {
                                                        $component->state($branch->id);
                                                    }
                                                }
                                            })
                                            ->disabled()
                                            ->preload(),

                                        Select::make('insurance_company_id')
                                            ->label('Société d\'assurance')
                                            ->relationship('insuranceCompany', 'name')
                                            ->required()
                                            ->preload(),
                                    ]),

                                Textarea::make('description')
                                    ->label('Description')
                                    ->maxLength(1000)
                                    ->columnSpanFull(),

                                FileUpload::make('insurance_contract_file')
                                    ->label('Pièce jointe du contrat d\'assurance')
                                    ->disk('public')
                                    ->directory('insurance_contracts')
                                    ->columnSpanFull(),

                                Toggle::make('is_managed')
                                    ->label('Géré par X-RE')
                                    ->columnSpanFull(),
                            ]),
                            
                        Forms\Components\Tabs\Tab::make('Vehicules')
                            ->icon('heroicon-o-truck')
                            ->schema([
                                Select::make('vehicles')
                                    ->label('Véhicules assignés')
                                    ->multiple()
                                    ->searchable()
                                    ->helperText('Sélectionnez les véhicules assignés à ce contrat d\'assurance')
                                    ->options(
                                        Vehicle::where('company_account_id', Auth::user()->company_account_id)
                                            ->orderBy('plate_number')
                                            ->pluck('plate_number', 'id')
                                            ->toArray()
                                    )
                                    ->afterStateHydrated(function ($component, $state, $record) {
                                        // When editing, load the associated vehicles
                                        if ($record) {
                                            $vehicleIds = InsurancePolicyVehicle::where('insurance_policy_id', $record->id)
                                                ->pluck('vehicle_id')
                                                ->toArray();
                                            $component->state($vehicleIds);
                                        }
                                    })
                                    ->columnSpanFull()
                            ]),
                    ])
                    ->columnSpanFull()
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('reference')
                    ->label('Reference')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('policy_number')
                    ->label('Numéro de police')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Nom de l\'assuré')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('effective_date')
                    ->label('Date d\'effet')
                    ->date()
                    ->sortable(),

                TextColumn::make('end_date')
                    ->label('Date de fin')
                    ->date()
                    ->sortable(),

                TextColumn::make('amount')
                    ->label('Montant')
                    ->money('XOF')
                    ->sortable(),

                TextColumn::make('garantee')
                    ->label('Garantie')
                    ->formatStateUsing(function ($record) {
                        $garanteeId = $record->garantee;
                        $garantee = \App\Models\Garantee::find($garanteeId);
                        return $garantee ? $garantee->name : null;
                    })
                    ->searchable()
                    ->sortable(),

                TextColumn::make('insuranceCompany.name')
                    ->label('Société d\'assurance')
                    ->searchable()
                    ->sortable(),

                IconColumn::make('is_managed')
                    ->label('Géré')
                    ->boolean(),
            ])
            ->filters([
                // Tables\Filters\SelectFilter::make('garantee')
                //     ->relationship('garantee', 'name', fn ($query) => $query->select('id', 'name'))
                //     ->preload(),
                
                Tables\Filters\SelectFilter::make('insurance_company_id')
                    ->relationship('insuranceCompany', 'name')
                    ->label('Société d\'assurance')

                    ->preload(),
                
                Tables\Filters\Filter::make('end_date')
                    ->form([
                        Forms\Components\DatePicker::make('expires_before')
                            ->label('Expire avant'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['expires_before'],
                                fn (Builder $query, $date): Builder => $query->where('end_date', '<=', $date),
                            );
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInsurancePolicies::route('/'),
            'create' => Pages\CreateInsurancePolicy::route('/create'),
            'edit' => Pages\EditInsurancePolicy::route('/{record}/edit'),
        ];
    }


    public function vehicles()
    {
        return $this->belongsToMany(Vehicle::class, 'insurancepolicyvehicle', 'insurance_policy_id', 'vehicle_id');
    }
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        // Always filter by company
        $query = $query->where('company_account_id', $user->company_account_id);

        // If not a super user, only show vehicles assigned to the user through their profile
        if (!$user->is_super_user) {
            // Get vehicle IDs from user's profile
            $vehicleIds = $user->profile?->vehicles ?? [];
            
            // If there are no vehicles assigned, return an empty query
            if (empty($vehicleIds)) {
                $query->whereRaw('1 = 0'); // This ensures no results
                return $query;
            }

            // Filter the query to include only insurance policies that have insurance policy vehicles with vehicle IDs in the user's profile
            $query = $query->whereHas('vehicles', function (Builder $query) use ($vehicleIds) {
                $query->whereIn('vehicle_id', $vehicleIds);
            });
        }

        return $query;
    }
}
