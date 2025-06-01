<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SubscriptionResource\Pages;
use App\Models\Subscription;
use App\Models\Company;
use App\Models\Package;
use Filament\Forms\Form;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables;

class SubscriptionResource extends Resource
{
    protected static ?string $model = Subscription::class;

    // Group the navigation under a heading called "Subscription"
    protected static ?string $navigationGroup = 'Subscription';

    // Default icon (change if you want)
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-list';

    /**
     * Override Filament's default single nav item
     * to provide two separate links: "List" and "Create".
     */
    public static function getNavigationItems(): array
    {
        return [
            NavigationItem::make()
                ->label('List Subscriptions')
                ->icon('heroicon-o-rectangle-stack')
                ->group('Subscription')
                ->url(self::getUrl('index'))
                ->sort(1),

        ];
    }

    /**
     * Define the form fields for create/edit.
     */
    public static function form(Form $form): Form
    {
        return $form->schema([
            Select::make('company_id')
                ->label('Company')
                ->options(
                    Company::query()
                        ->pluck('name', 'id')
                        ->toArray()
                )
                ->searchable()
                ->required(),

            Select::make('package_id')
                ->label('Package')
                ->options(
                    Package::query()
                        ->pluck('name', 'id')
                        ->toArray()
                )
                ->searchable()
                ->required(),

            TextInput::make('vehicle_unit_price')
                ->label('Prix unitaire par Véhicule')
                ->numeric()
                ->step('0.01'),

            TextInput::make('vehicle_number')
                ->label('Nombre de Véhicules')
                ->numeric()
                ->default(1),

            TextInput::make('discount_rate_global')
                ->label('Discount global (%)')
                ->numeric()
                ->step('0.01')
                ->default(0),

            TextInput::make('discount_rate_per_vehicle')
                ->label('Discount par véhicule (%)')
                ->numeric()
                ->step('0.01')
                ->default(0),

            TextInput::make('amount')
                ->label('Montant total')
                ->numeric()
                ->step('0.01')
                ->default(0),

            TextInput::make('status')
                ->label('Statut')
                ->default('active'),

            DatePicker::make('start_date')
                ->label('Date de début')
                ->displayFormat('d/m/Y')
                ->required(),

            DatePicker::make('end_date')
                ->label('Date de fin')
                ->displayFormat('d/m/Y')
                ->required(),
        ]);
    }

    /**
     * Define the table columns for the index page.
     */
    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('company.name')
                ->label('Company')
                ->searchable()
                ->sortable(),
            Tables\Columns\TextColumn::make('package.name')
                ->label('Package')
                ->searchable()
                ->sortable(),
            Tables\Columns\TextColumn::make('vehicle_number')
                ->label('Veh. Number')
                ->sortable(),
            Tables\Columns\TextColumn::make('vehicle_unit_price')
                ->label('Unit Price')
                ->sortable(),
            Tables\Columns\TextColumn::make('amount')
                ->label('Montant total')
                ->sortable(),
            Tables\Columns\TextColumn::make('status')
                ->label('Statut')
                ->sortable(),
            Tables\Columns\TextColumn::make('start_date')
                ->label('Date début')
                ->date(),
            Tables\Columns\TextColumn::make('end_date')
                ->label('Date fin')
                ->date(),
        ])
        ->filters([
            // If you want to add any filters, define them here
        ])
        ->actions([
            Tables\Actions\EditAction::make(),
            Tables\Actions\DeleteAction::make(),
        ])
        ->bulkActions([
            Tables\Actions\DeleteBulkAction::make(),
        ]);
    }

    /**
     * Register the Filament pages for this resource.
     */
    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListSubscriptions::route('/'),
            'create' => Pages\CreateSubscription::route('/create'),
            'edit'   => Pages\EditSubscription::route('/{record}/edit'),
        ];
    }
}
