<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CompanyResource\Pages;
use App\Models\Company;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables;
use Filament\Navigation\NavigationItem;

class CompanyResource extends Resource
{
    protected static ?string $model = Company::class;

    // Group the navigation under a heading called "Companies"
    protected static ?string $navigationGroup = 'Companies';

    // Default icon (feel free to change)
    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    // We won't use the single nav item that Filament usually makes
    // Instead, we override getNavigationItems() below.
    public static function getNavigationItems(): array
    {
        return [
            NavigationItem::make()
                ->label('Companies')
                ->icon('heroicon-o-squares-2x2')
                ->group('Companies')
                ->url(self::getUrl('index'))
                ->sort(1),

        ];
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->label('Nom Compagnie')
                ->required(),
            Forms\Components\TextInput::make('rccm')
                ->label('Numéro Registration'),
            Forms\Components\TextInput::make('dfe')
                ->label('Details Fiscal'),
            Forms\Components\TextInput::make('address')
                ->label('Address'),
            // Optional file uploads if you store the file paths in DB:
            Forms\Components\FileUpload::make('rccm_file')
                ->label('Fichier Fiscal Registration'),
            Forms\Components\FileUpload::make('dfe_file')
                ->label('Fichier DFE Registration'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
        ->defaultSort('created_at', 'desc')
        ->columns([
            Tables\Columns\TextColumn::make('name')
                ->label('Nom Compagnie')
                ->searchable()
                ->sortable(),
            Tables\Columns\TextColumn::make('rccm')
                ->label('Numéro Registration')
                ->searchable()
                ->sortable(),
            Tables\Columns\TextColumn::make('dfe')
                ->label('Details Fiscal')
                ->searchable()
                ->sortable(),
            Tables\Columns\TextColumn::make('address')
                ->label('Address')
                ->searchable()
                ->sortable(),
        ]);
    }

    public static function getRelations(): array
    {
        return [
            // Define any Eloquent relationships to show on the Company detail page
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListCompanies::route('/'),
            'create' => Pages\CreateCompany::route('/create'),
            'edit'   => Pages\EditCompany::route('/{record}/edit'),
        ];
    }
}
