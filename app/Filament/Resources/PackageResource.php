<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PackageResource\Pages;
use App\Models\Package;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables;
use Filament\Navigation\NavigationItem;

class PackageResource extends Resource
{
    protected static ?string $model = Package::class;

    // Group the navigation under a heading called "Package"
    protected static ?string $navigationGroup = 'Package';

    // Default icon (change if you want)
    protected static ?string $navigationIcon = 'heroicon-o-gift';

    // We won't use the single nav item Filament normally makes
    // Instead, we override getNavigationItems() to show two links.
    public static function getNavigationItems(): array
    {
        return [
            NavigationItem::make()
                ->label('List Packages')
                ->icon('heroicon-o-rectangle-stack')
                ->group('Package')
                ->url(self::getUrl('index'))
                ->sort(1),

        ];
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->label('Nom')
                ->required(),

            Forms\Components\TextInput::make('description')
                ->label('Description')
                ->maxLength(255),

            Forms\Components\TextInput::make('price_month')
                ->label('Prix par Mois')
                ->numeric(),

            Forms\Components\TextInput::make('price_year')
                ->label('Prix par An')
                ->numeric(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nom')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('description')
                    ->label('Description')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('price_month')
                    ->label('Prix par Mois')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('price_year')
                    ->label('Prix par An')
                    ->searchable()
                    ->sortable(),
            ])
            ->filters([
                // Define any table filters if needed
            ])
            ->actions([
                // Default table row actions like Edit, Delete
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListPackages::route('/'),
            'create' => Pages\CreatePackage::route('/create'),
            'edit'   => Pages\EditPackage::route('/{record}/edit'),
        ];
    }
}
