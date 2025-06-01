<?php
// filepath: /home/digidev/Bureau/logix_laravel/logixlaravel/app/Filament/Resources/VehicleOwnerResource.php

/*namespace App\Filament\Resources;

use App\Filament\Resources\VehicleOwnerResource\Pages;
use App\Models\CompanyAccount;
use App\Models\VehicleOwner;
use Filament\Forms;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Log;

class VehicleOwnerResource extends Resource
{
    protected static ?string $model = VehicleOwner::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    protected static ?string $navigationGroup = 'Gestion de Flotte';
    protected static ?string $navigationLabel = 'Propriétaires de véhicules';
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Section::make('Informations du propriétaire')
                ->schema([
                    Grid::make(2)
                        ->schema([
                            TextInput::make('owner_name')
                                ->label('Nom du propriétaire')
                                ->required()
                                ->maxLength(255),

                            Select::make('company_account_id')
                                ->label('Compte Entreprise')
                                ->options(function () {
                                    return CompanyAccount::with('company')
                                        ->get()
                                        ->mapWithKeys(function ($account) {
                                            return [$account->id => $account->company->name ?? 'Unknown'];
                                        });
                                })
                                ->searchable()
                                ->required(),
                        ]),

                    Grid::make(2)
                        ->schema([
                            TextInput::make('owner_email')
                                ->label('Email')
                                ->email()
                                ->maxLength(255),

                            TextInput::make('owner_phone_number')
                                ->label('Numéro de téléphone')
                                ->tel()
                                ->maxLength(20),
                        ]),

                    Toggle::make('is_active')
                        ->label('Actif')
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('owner_name')
                    ->label('Nom')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('owner_email')
                    ->label('Email')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('owner_phone_number')
                    ->label('Téléphone')
                    ->searchable()
                    ->sortable(),
                
                TextColumn::make('companyAccount.company.name')
                    ->label('Entreprise')
                    ->searchable()
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Actif')
                    ->boolean(),

                TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('company_account_id')
                    ->label('Entreprise')
                    ->options(function () {
                        return CompanyAccount::with('company')
                            ->get()
                            ->mapWithKeys(function ($account) {
                                return [$account->id => $account->company->name ?? 'Unknown'];
                            });
                    })
                    ->searchable(),
                
                TernaryFilter::make('is_active')
                    ->label('Actif'),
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
            'index' => Pages\ListVehicleOwners::route('/'),
            'create' => Pages\CreateVehicleOwner::route('/create'),
            'edit' => Pages\EditVehicleOwner::route('/{record}/edit'),
        ];
    }    
}*/