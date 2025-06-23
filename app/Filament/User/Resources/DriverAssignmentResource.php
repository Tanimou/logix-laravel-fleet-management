<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\DriverAssignmentResource\Pages;
use App\Models\User;
use App\Models\Driver;
use App\Services\LoggingService;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Actions\Action;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class DriverAssignmentResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-key';
    protected static ?string $navigationGroup = 'Gestion de conducteurs';
    protected static ?string $navigationLabel = 'Affectation de conducteurs';
    protected static ?int $navigationSort = 40;
    public static function getPluralModelLabel(): string
    {
        return 'Affectation de conducteurs';
    }
    // Set this resource to be edit-only (no creation or deletion)
    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            // The form is intentionally left empty as we're handling driver assignment
            // through a custom action instead of the default form
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('full_name')
                    ->label('Utilisateur')
                    ->searchable()
                    ->sortable(),
                    
                TextColumn::make('driver_count')
                    ->label('Nombre de conducteurs')
                    ->getStateUsing(function (User $record) {
                        return is_array($record->assigned_drivers) ? count($record->assigned_drivers) : 0;
                    })
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        return $query->orderByRaw('JSON_LENGTH(assigned_drivers) ' . $direction);
                    }),
            ])
            ->filters([
                // No filters needed for this simple view
            ])
            ->actions([
                Action::make('view_drivers')
                    ->label('Voir les conducteurs')
                    ->icon('heroicon-o-user-group')
                    ->color('info')
                    ->modalHeading(fn (User $record) => "Conducteurs assignés à : {$record->full_name}")
                    ->modalWidth('3xl')
                    ->modalContent(function (User $record) {
                        if (!is_array($record->assigned_drivers) || empty($record->assigned_drivers)) {
                            return new HtmlString('<div class="p-4 rounded-md bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300">Aucun conducteur assigné à cet utilisateur.</div>');
                        }
                        
                        $drivers = Driver::whereIn('id', $record->assigned_drivers)->get();
                        
                        $html = '<div class="space-y-2">';
                        foreach ($drivers as $driver) {
                            $html .= '<div class="p-3 rounded-lg flex justify-between items-center bg-gray-100 dark:bg-gray-700">';
                            $html .= '<div class="flex items-center">';
                            $html .= '<div class="text-primary-600 dark:text-primary-400 mr-2"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="h-5 w-5 fill-current"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zm-4 7a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg></div>';
                            $html .= '<span class="text-gray-900 dark:text-gray-100 font-medium">' . htmlspecialchars($driver->full_name) . '</span>';
                            $html .= '</div>';
                            
                            if ($driver->phone_number) {
                                $html .= '<div class="text-sm text-gray-500 dark:text-gray-400">';
                                $html .= '<span class="inline-flex items-center">';
                                $html .= '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="h-4 w-4 mr-1"><path fill="currentColor" d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 01 4.11 2h3a2 2 0 012 1.72c.127.96.362 1.903.7 2.81a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.908.339 1.85.574 2.81.7A2 2 0 0122 16.92z" /></svg>';
                                $html .= htmlspecialchars($driver->phone_number);
                                $html .= '</span>';
                                $html .= '</div>';
                            }
                            
                            $html .= '</div>';
                        }
                        $html .= '</div>';
                        
                        return new HtmlString($html);
                    })
                    ->modalSubmitAction(false),
                    
                Tables\Actions\EditAction::make()
                    ->label('Assigner des conducteurs')
                    ->modalHeading(fn (User $record) => "Assigner des conducteurs à : {$record->full_name}")
                    ->modalWidth('lg')
                    ->form([
                        \Filament\Forms\Components\Checkbox::make('select_all_drivers')
                            ->label('Sélectionner tous les conducteurs')
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set) {
                                // If checked, get all active driver IDs from company
                                if ($state) {
                                    $user = Auth::user();
                                    $companyAccountId = $user->company_account_id;
                                    
                                    // Get all driver IDs
                                    $allDriverIds = Driver::where('company_account_id', $companyAccountId)
                                        ->where('is_active', true)
                                        ->pluck('id')
                                        ->toArray();
                                    
                                    // Set all driver IDs to selected
                                    $set('drivers', $allDriverIds);
                                } else {
                                    // If unchecked, clear selection
                                    $set('drivers', []);
                                }
                            })
                            ->dehydrated(false), // Don't include in form data
                            
                        \Filament\Forms\Components\Select::make('drivers')
                            ->label('Conducteurs')
                            ->options(function () {
                                // Get current user's company account
                                $user = Auth::user();
                                $companyAccountId = $user->company_account_id;
                                
                                // Get all active drivers for this company
                                $drivers = Driver::where('company_account_id', $companyAccountId)
                                    ->where('is_active', true)
                                    ->get();
                                
                                // Format options with names and phone numbers
                                $options = [];
                                foreach ($drivers as $driver) {
                                    $label = $driver->full_name;
                                    if ($driver->phone_number) {
                                        $label .= ' (' . $driver->phone_number . ')';
                                    }
                                    $options[$driver->id] = $label;
                                }
                                
                                return $options;
                            })
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->required()
                            ->getOptionLabelsUsing(function ($values) {
                                // Get the drivers with these IDs
                                $drivers = Driver::whereIn('id', $values)->get();
                                $labels = [];
                                
                                // Map IDs to names and phone numbers
                                foreach ($drivers as $driver) {
                                    $label = $driver->full_name;
                                    if ($driver->phone_number) {
                                        $label .= ' (' . $driver->phone_number . ')';
                                    }
                                    $labels[$driver->id] = $label;
                                }
                                
                                return $labels;
                            }),
                    ])
                    ->mutateRecordDataUsing(function (array $data, User $record): array {
                        // Set the initial values to show existing assigned drivers
                        $data['drivers'] = $record->assigned_drivers ?? [];
                        return $data;
                    })
                    ->using(function (User $record, array $data) {
                        // Store original drivers for logging
                        $beforeDrivers = $record->assigned_drivers ?? [];
                        
                        // Update assigned drivers
                        $record->assigned_drivers = $data['drivers'];
                        $record->save();
                        //for each driver, set supervisor to the user id
                        foreach ($data['drivers'] as $driverId) {
                            $driver = Driver::find($driverId);
                            if ($driver) {
                                $driver->supervisor = $record->id; // Assuming supervisor is the field to set
                                $driver->save();
                            }
                        }
                        // Get driver names for logging
                        $beforeDriverDetails = Driver::whereIn('id', $beforeDrivers)->pluck('full_name')->toArray();
                        $afterDriverDetails = Driver::whereIn('id', $data['drivers'])->pluck('full_name')->toArray();
                        
                        // Log the action
                        $user = Auth::user();
                        LoggingService::logAction(
                            $user,
                            'update',
                            $user->company_account_id,
                            "Drivers assigned to user {$record->full_name}",
                            $record->id,
                            'user',
                            [
                                'before' => [
                                    'drivers' => $beforeDriverDetails,
                                    'count' => count($beforeDrivers)
                                ],
                                'after' => [
                                    'drivers' => $afterDriverDetails, 
                                    'count' => count($data['drivers'])
                                ],
                            ]
                        );
                        
                        return $record;
                    })
                    ->visible(function (User $record) {
                        $user = Auth::user();
                        
                        // Super users can always edit
                        if ($user->is_super_user) {
                            return true;
                        }
                        
                        // Check if user has admin permission for driver module
                        if ($user->profile && $user->profile->permissions) {
                            foreach ($user->profile->permissions as $permission) {
                                if (($permission['module_code'] ?? '') === 'gestion_conducteur' && 
                                    ($permission['permission'] ?? '') === 'admin') {
                                    return true;
                                }
                            }
                        }
                        
                        return false;
                    }),
            ])
            ->bulkActions([
                // No bulk actions
            ]);
    }
    
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDriverAssignments::route('/'),
            // No edit route to force using modal editing
        ];
    }
    
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        
        // Only show users for the current company account
        $user = Auth::user();
        $query->where('company_account_id', $user->company_account_id)
        ->where('is_super_user', false);
        

        
        return $query;
    }
}