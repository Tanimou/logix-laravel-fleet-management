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
use App\Enums\VehicleCategoryEnum;
use App\Enums\ContractTypeEnum; // Added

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
            // Added: Vehicle Category Dropdown
            Forms\Components\Select::make('vehicle_category')
                ->label('Catégorie de véhicule')
                ->options([
                    VehicleCategoryEnum::VTC->value => 'Vtc',
                    VehicleCategoryEnum::TRUCK->value => 'Transport de marchandise',
                ])
                ->required()
                ->native(false), 
            Forms\Components\Select::make('contract_type') // Added
                ->label('Type de contrat')
                ->options(ContractTypeEnum::class)
                ->required() // Make it required as per user request
                ->native(false),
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
            // Added: Display Vehicle Category in table
            Tables\Columns\TextColumn::make('vehicle_category')
                ->label('Vehicle Category')
                ->badge()
                ->searchable()
                ->sortable(),
            Tables\Columns\TextColumn::make('contract_type') // Added
                ->label('Type de contrat')
                ->badge()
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
