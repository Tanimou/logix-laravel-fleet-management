<?php
// filepath: /home/digidev/Bureau/logix_laravel/logixlaravel/app/Filament/Resources/VehicleOwnerResource.php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\VehicleOwnerResource\Pages;
use App\Models\CompanyAccount;
use App\Models\VehicleOwner;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Illuminate\Support\Facades\Auth;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;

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
    protected static ?string $navigationGroup = 'Gestion de flotte';
    protected static ?string $navigationLabel = 'Propriétaires de véhicules';
    protected static ?int $navigationSort = 10;
    public static function getPluralModelLabel(): string
    {
        return 'Propriétaires';
    }
    public static function form(Form $form): Form
    {
        return $form->schema([
            Hidden::make('company_account_id')
                ->default(fn () => Auth::user()->company_account_id),

            Section::make('Informations du propriétaire')
                ->schema([
                    Grid::make(2)
                        ->schema([
                            TextInput::make('owner_name')
                                ->label('Nom du propriétaire')
                                ->required()
                                ->maxLength(255),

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
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        // Always filter by company
        $query = $query->where('company_account_id', $user->company_account_id);

        
        return $query;
    }  
}