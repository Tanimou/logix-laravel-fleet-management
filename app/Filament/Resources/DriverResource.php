<?php

/*namespace App\Filament\Resources;

use App\Filament\Resources\DriverResource\Pages;
use App\Models\Driver;
use App\Models\CompanyAccount;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;

class DriverResource extends Resource
{
    protected static ?string $model = Driver::class;

    protected static ?string $navigationIcon = 'heroicon-o-user';
    
    protected static ?string $navigationGroup = 'Drivers';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('Driver Information')
                    ->tabs([
                        Forms\Components\Tabs\Tab::make('Basic Information')
                            ->schema([
                                Forms\Components\TextInput::make('full_name')
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('username')
                                    ->required()
                                    ->unique(ignorable: fn ($record) => $record)
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('email')
                                    ->email()
                                    ->unique(ignorable: fn ($record) => $record)
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('phone_number')
                                    ->tel()
                                    ->required(),
                                Forms\Components\TextInput::make('address')
                                    ->maxLength(255),
                                // FIX: Change the relationship to just companyAccount with direct ID and name
                                Forms\Components\Select::make('company_account_id')
                                    ->relationship('companyAccount', 'id')
                                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->company?->name ?? 'No Company Name')
                                    ->searchable()
                                    ->preload()
                                    ->required(),
                                // FIX: Add null handling for supervisor
                                Forms\Components\Select::make('supervisor')
                                    ->relationship('supervisor', 'id')
                                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->name ?? 'No Name')
                                    ->searchable()
                                    ->preload(),
                                Forms\Components\Toggle::make('is_active')
                                    ->required()
                                    ->default(true),
                            ]),
                        

                            
                        Forms\Components\Tabs\Tab::make('Identification')
                            ->schema([
                                Forms\Components\TextInput::make('cni_number')
                                    ->label('CNI Number')
                                    ->maxLength(255),
                                Forms\Components\FileUpload::make('cni_file')
                                    ->label('CNI Document')
                                    ->image()
                                    ->directory('driver-cni')
                                    ->preserveFilenames()
                                    ->maxSize(5120),

                            ]),
                            
                        Forms\Components\Tabs\Tab::make('Driver License')
                            ->schema([
                                Forms\Components\TextInput::make('pc_number')
                                    ->label('License Number')
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('pc_category')
                                    ->label('License Category')
                                    ->maxLength(255),
                                Forms\Components\DatePicker::make('pc_delivery_date')
                                    ->label('License Issuance Date'),
                                Forms\Components\TextInput::make('pc_delivery_lieu')
                                    ->label('License Issued At')
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('pc_validity_duration')
                                    ->label('License Validity Duration')
                                    ->maxLength(255),
                                Forms\Components\FileUpload::make('pc_file')
                                    ->label('License Document')
                                    ->image()
                                    ->directory('driver-licenses')
                                    ->preserveFilenames()
                                    ->maxSize(5120),
                            ]),
                            
                        Forms\Components\Tabs\Tab::make('Location')
                            ->schema([
                                Forms\Components\TextInput::make('lat')
                                    ->label('Latitude')
                                    ->numeric()
                                    ->step('0.000001'),
                                Forms\Components\TextInput::make('long')
                                    ->label('Longitude')
                                    ->numeric()
                                    ->step('0.000001'),
                                //Forms\Components\View::make('filament.forms.components.map-picker'),
                            ]),
                    ])
                    ->columnSpan('full'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                // FIX: Uncomment and fix image column

                Tables\Columns\TextColumn::make('full_name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('phone_number')
                    ->searchable(),
                // FIX: Change to a safer way to display company name
                Tables\Columns\TextColumn::make('companyAccount.id')
                    ->label('Company')
                    ->formatStateUsing(fn ($record) => $record->companyAccount?->company?->name ?? 'N/A'),
                Tables\Columns\IconColumn::make('is_active')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                // FIX: Change filter to use safer relationship
                Tables\Filters\SelectFilter::make('company')
                    ->relationship('companyAccount', 'id')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->company?->name ?? 'No Company Name')
                    ->label('Company'),
                Tables\Filters\SelectFilter::make('supervisor')
                    ->relationship('supervisor', 'id')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->name ?? 'No Name')
                    ->label('Supervisor'),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Active'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\Action::make('toggleActive')
                    ->label(fn (Driver $record): string => $record->is_active ? 'Deactivate' : 'Activate')
                    ->icon(fn (Driver $record): string => $record->is_active ? 'heroicon-o-x-circle' : 'heroicon-o-check-circle')
                    ->color(fn (Driver $record): string => $record->is_active ? 'danger' : 'success')
                    ->action(fn (Driver $record) => $record->update(['is_active' => !$record->is_active])),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\BulkAction::make('activateBulk')
                        ->label('Activate Selected')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn (Builder $query) => $query->update(['is_active' => true])),
                    Tables\Actions\BulkAction::make('deactivateBulk')
                        ->label('Deactivate Selected')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->action(fn (Builder $query) => $query->update(['is_active' => false])),
                ]),
            ]);
    }
    
    public static function getRelations(): array
    {
        return [
            // You can add relations here if needed
        ];
    }
    
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDrivers::route('/'),
            'create' => Pages\CreateDriver::route('/create'),
            'edit' => Pages\EditDriver::route('/{record}/edit'),
        ];
    }    
}*/