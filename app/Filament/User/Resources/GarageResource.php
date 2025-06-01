<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\GarageResource\Pages;
use App\Models\Garage;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Grid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class GarageResource extends Resource
{
    protected static ?string $model = Garage::class;

    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';
    protected static ?string $navigationGroup = 'Gestion des maintenances';
    protected static ?string $navigationLabel = 'Garages';
    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Hidden::make('company_account_id')
                ->default(fn () => Auth::user()->company_account_id),

            Section::make('Garage Information')
                ->schema([
                    Grid::make(2)
                        ->schema([
                            TextInput::make('name')
                                ->label('Nom du garage')
                                ->required()
                                ->maxLength(255),

                            TextInput::make('garage_manager')
                                ->label('Responsable du garage')
                                ->required()
                                ->maxLength(255),
                        ]),

                    Grid::make(2)
                        ->schema([
                            TextInput::make('garage_manager_phone_number')
                                ->label('Numéro de téléphone du responsable')
                                ->tel()
                                ->required(),

                            TextInput::make('garage_location')
                                ->label('Location')
                                ->required(),
                        ]),

                    Grid::make(2)
                        ->schema([
                            TextInput::make('lat')
                                ->label('Latitude')
                                ->numeric(),

                            TextInput::make('long')
                                ->label('Longitude')
                                ->numeric(),
                        ]),

                    TextInput::make('description')
                        ->label('Description')
                        ->maxLength(255),

                    Toggle::make('is_active')
                        ->label('Active')
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nom du garage')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('garage_manager')
                    ->label('Responsable')
                    ->searchable(),
                Tables\Columns\TextColumn::make('garage_manager_phone_number')
                    ->label('Numéro de téléphone'),
                Tables\Columns\TextColumn::make('garage_location')
                    ->label('Emplacement')
                    ->searchable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Statut')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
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
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGarages::route('/'),
            'create' => Pages\CreateGarage::route('/create'),
            'edit' => Pages\EditGarage::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('company_account_id', Auth::user()->company_account_id);
    }
}