<?php

/*namespace App\Filament\Resources;

use App\Filament\Resources\ProfileResource\Pages;
use App\Models\Profile;
use App\Models\Vehicle;
use App\Models\CompanyAccount;
use Filament\Forms\Form;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Filament\Forms\Components\{
    Section,
    Grid,
    TextInput,
    Toggle,
    Repeater,
    Radio,
    Hidden,
    Select
};


class ProfileResource extends Resource
{
    protected static ?string $model = Profile::class;

    protected static ?string $navigationGroup = 'Companies';
    protected static ?string $navigationIcon  = 'heroicon-o-user-group';


    public static function getNavigationItems(): array
    {
        return [
            NavigationItem::make()
                ->label('Profiles')
                ->icon('heroicon-o-rectangle-stack')
                ->group('Companies')
                ->url(self::getUrl('index'))
                ->sort(3),
        ];
    }


    public static function form(Form $form): Form
    {
        return $form->schema([
            Section::make('Profile Information')
                ->schema([
                    Grid::make(2)->schema([
                        TextInput::make('profile_name')
                            ->label('Nom du Profile')
                            ->required()
                            ->columnSpan(1),

                        // Company Account selection
                        Select::make('company_account_id')
                            ->label('Compagnie')
                            ->options(function () {
                                return CompanyAccount::with('company')
                                    ->get()
                                    ->mapWithKeys(function ($account) {
                                        return [
                                            $account->id => $account->company
                                                ? $account->company->name
                                                : 'Unknown'
                                        ];
                                    });
                            })
                            ->searchable()
                            ->reactive()
                            // live onChange or onBlur if you want immediate updates
                            ->live(onBlur: true)
                            ->required()
                            ->columnSpan(1)
                            ->afterStateUpdated(function (callable $set, $state) {
                                Log::info('Fetching modules for company_account_id:', ['companyAccountId' => $state]);

                                // 1) Find the company ID from the selected company account
                                $companyAccount = CompanyAccount::find($state);
                                $companyId = $companyAccount ? $companyAccount->company_id : null;

                                // 2) Load modules for that company
                                $modulesData = static::getModulesForCompany($companyId);

                                // 3) Convert to a standard array with default 'viewer' permission
                                $array = $modulesData->map(fn($m) => [
                                    'id'         => $m->id,
                                    'code'       => $m->code,
                                    'name'       => $m->name,
                                    'permission' => 'viewer',
                                ])->values()->toArray();

                                // 4) Set the repeater state
                                $set('permissions', $array);
                                Log::info('Modules data prepared:', ['modules' => $array]);
                            }),

                        // The Repeater for permissions
                        Repeater::make('permissions')
                            ->label('Gestion des Modules')
                            ->columns(2)
                            ->columnSpan(2)  // The repeater itself spans both columns
                            ->schema([
                                TextInput::make('name')
                                    ->label('Module')
                                    ->disabled()
                                    ->columnSpan(1),

                                Radio::make('permission')
                                    ->options([
                                        'admin'  => 'Admin',
                                        'editor' => 'Éditeur',
                                        'viewer' => 'Viewer',
                                    ])
                                    ->default('viewer')
                                    ->required()
                                    ->columnSpan(1),
                            ])
                            ->default([])
                            ->deletable(false)
                            ->reorderableWithDragAndDrop(false)
                            ->addable(false)
                            ->required(),

                        // Vehicles multi-select
                        Select::make('vehicles')
                            ->label('Véhicules')
                            ->multiple()
                            ->searchable()
                            ->options(
                                Vehicle::orderBy('plate_number')
                                    ->pluck('plate_number', 'id')
                                    ->toArray()
                            )
                            ->required()
                            ->helperText('Sélectionnez au moins un véhicule.')
                            ->columnSpan(2),
                    ]),

                    Toggle::make('is_manager')
                        ->label('Est Manager?')
                        ->default(false),
                ]),
        ]);
    }


    public static function fillForm(Form $form, $record): Form 
    {
        if (!$record) {
            // On create, there's no existing record to fill
            return $form;
        }

        Log::info('Filling form for profile', ['profile_id' => $record->id]);

        // 1) Convert $record->permissions to a consistent array
        $decodedPermissions = static::normalizePermissions($record->permissions);

        // 2) Load modules from subscription
        $companyAccount = CompanyAccount::find($record->company_account_id);
        $companyId = $companyAccount ? $companyAccount->company_id : null;
        $modules = static::getModulesForCompany($companyId);

        // 3) Build final array for the repeater
        $formattedPermissions = [];
        foreach ($modules as $module) {
            $existing = collect($decodedPermissions)->first(function ($item) use ($module) {
                // Compare either module_id or module_code
                return ($item['module_id'] ?? null) == $module->id
                    || ($item['module_code'] ?? null) == $module->code;
            });

            $formattedPermissions[] = [
                'id'         => $module->id,
                'code'       => $module->code,
                'name'       => $module->name,
                'permission' => $existing ? ($existing['permission'] ?? 'viewer') : 'viewer',
            ];
        }

        // 4) Fill the form
        $form->fill([
            'profile_name'       => $record->profile_name,
            'company_account_id' => $record->company_account_id,
            'is_manager'         => $record->is_manager,
            'vehicles'           => $record->vehicles,  // array of IDs
            'permissions'        => $formattedPermissions,
        ]);

        return $form;
    }


    protected static function normalizePermissions($raw): array
    {
        // If raw is null or not set
        if (empty($raw)) {
            return [];
        }
        // If it's already an array, handle each item
        if (is_array($raw)) {
            $result = [];
            foreach ($raw as $item) {
                $result[] = static::normalizeOnePermission($item);
            }
            return $result;
        }
        // If it's a single object
        if (is_object($raw)) {
            // Possibly a single PermissionTuple or an array-like object
            return [ static::normalizeOnePermission($raw) ];
        }

        // If it's a string, assume JSON or fallback
        if (is_string($raw)) {
            $maybeArray = json_decode($raw, true);
            if (is_array($maybeArray)) {
                // Might be an array or single item
                if (isset($maybeArray['module_code']) || isset($maybeArray['module_id'])) {
                    // Single item
                    return [ static::normalizeOnePermission($maybeArray) ];
                }
                // Otherwise assume it's an array of items
                $result = [];
                foreach ($maybeArray as $item) {
                    $result[] = static::normalizeOnePermission($item);
                }
                return $result;
            }
        }

        // Fallback
        return [];
    }


    protected static function normalizeOnePermission($item): array
    {
        // If item is an object (PermissionTuple or embedded doc)
        if (is_object($item)) {
            if (method_exists($item, 'to_dict')) {
                return $item->to_dict(); // e.g. PermissionTuple's to_dict()
            } else {
                // Attempt to access properties
                return [
                    'module_id'   => optional($item->module_id)->id ?? null,
                    'module_code' => $item->module_code ?? '',
                    'permission'  => $item->permission  ?? 'viewer',
                ];
            }
        }

        // If item is a string, try JSON decode
        if (is_string($item)) {
            $decoded = json_decode($item, true);
            if (is_array($decoded)) {
                    $item = $decoded;            
                } else {

                    // fallback
                    return [
                        'module_id'   => null,
                        'module_code' => '',
                        'permission'  => 'viewer',
                    ];
                }
        }

        // If it's already an array
        if (is_array($item)) {
            return [
                'module_id'   => $item['module_id']   ?? null,
                'module_code' => $item['module_code'] ?? '',
                'permission'  => $item['permission']  ?? 'viewer',
            ];
        }

        // Fallback if none of the above
        return [
            'module_id'   => null,
            'module_code' => '',
            'permission'  => 'viewer',
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
        ->defaultSort('created_at', 'desc')
        ->columns([
            Tables\Columns\TextColumn::make('profile_name')
                ->label('Nom du Profile')
                ->searchable()
                ->sortable(),
            Tables\Columns\TextColumn::make('companyAccount.company.name')
                ->label('Compagnie')
                ->searchable()
                ->sortable(),
            Tables\Columns\IconColumn::make('is_manager')
                ->label('Manager?')
                ->boolean(),
        ])
        ->filters([
            SelectFilter::make('company_account_id')
                ->label('Compagnie')
                ->relationship('companyAccount.company', 'name')
                ->multiple()
                ->preload()
                ->searchable(),
            TernaryFilter::make('is_manager')
                ->label('Est Manager?'),
        ])
        ->actions([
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
            'index'  => Pages\ListProfiles::route('/'),
            'create' => Pages\CreateProfile::route('/create'),
            'edit'   => Pages\EditProfile::route('/{record}/edit'),
        ];
    }


    protected static function getModulesForCompany(?string $companyId): Collection
    {
        if (! $companyId) {
            return collect();
        }

        $subscription = \App\Models\Subscription::where('company_id', $companyId)
            ->first();
        Log::info('Subscription found:', ['subscription' => $subscription]);

        if (! $subscription) {
            Log::warning('No subscription found for company ID:', ['companyId' => $companyId]);
            return collect();
        }

        $packageId = $subscription->package_id;
        Log::info('Package ID retrieved:', ['packageId' => $packageId]);
        $packageModuleIds = \App\Models\PackageModules::where('package_id', $packageId)
            ->pluck('module_id')
            ->toArray();
        Log::info('Module IDs retrieved for package:', ['moduleIds' => $packageModuleIds]);

        return \App\Models\Module::whereIn('id', $packageModuleIds)->get();
    }
}*/
