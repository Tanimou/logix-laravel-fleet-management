<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\ProfileResource\Pages;
use App\Models\Profile;
use App\Models\Vehicle;
use App\Models\Module;
use App\Models\Subscription;
use Filament\Forms\Form;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Facades\Filament;
use Filament\Forms\Components\{
    Section,
    Grid,
    TextInput,
    Toggle,
    Repeater,
    Radio,
    Hidden,
    Select,
    Tabs,
    Checkbox,
};
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ProfileResource extends Resource
{
    protected static ?string $model = Profile::class;
    protected static ?string $navigationGroup = 'Paramètres';
    protected static ?string $navigationIcon = 'heroicon-o-shield-check';
    protected static ?int $navigationSort = 5;
    protected static ?string $navigationLabel = 'Profiles';

    public static function form(Form $form): Form
    {
        $companyId = Auth::user()->companyAccount->company_id;
        $modulesData = static::getModulesForCompany($companyId);
        
        // Get all available modules for the company
        $allModules = $modulesData->map(fn($m) => [
            'id'         => $m->id,
            'code'       => $m->code,
            'name'       => $m->name,
            'permission' => 'viewer',
        ])->values()->toArray();
        
        Log::info('Modules for company:', [
            'companyId' => $companyId,
            'modules'   => $allModules,
        ]);

        return $form->schema([
            Tabs::make('Profile Management')
                ->tabs([
                    // Tab 1: Basic Information
                    Tabs\Tab::make('Informations')
                        ->icon('heroicon-o-information-circle')
                        ->schema([
                            Section::make('Information du Profil')
                                ->schema([
                                    Grid::make(2)->schema([
                                        TextInput::make('profile_name')
                                            ->label('Nom du Profil')
                                            ->required()
                                            ->columnSpan(1),

                                        Hidden::make('company_account_id')
                                            ->default(fn () => Auth::user()->company_account_id),
                                    ]),

                                    Toggle::make('is_manager')
                                        ->label('Est un manager?')
                                        ->helperText('Les managers ont des privilèges additionnels dans leur périmètre')
                                        ->default(false),
                                ]),
                        ]),
                        
                    // Tab 2: Permissions and Modules
                    Tabs\Tab::make('Permissions & Modules')
                        ->icon('heroicon-o-shield-check')
                        ->schema([
                            Section::make('Sélection des Modules')
                                ->schema([
                                    Select::make('selected_modules')
                                        ->label('Modules Actifs')
                                        ->helperText('Sélectionnez les modules auxquels ce profil aura accès')
                                        ->options(function() use ($modulesData) {
                                            return $modulesData->pluck('name', 'code')->toArray();
                                        })
                                        ->multiple()
                                        ->required()
                                        ->reactive()
                                        ->afterStateUpdated(function (callable $set, $state, $get) use ($allModules) {
                                            // Get current permissions to preserve existing permission levels
                                            $currentPermissions = $get('permissions') ?: [];
                                            // Create a map of module code to current permission level
                                            $permissionMap = collect($currentPermissions)->mapWithKeys(function ($item) {
                                                return [$item['code'] => $item['permission']];
                                            })->toArray();
                                            
                                            // Filter permissions to only include selected modules
                                            // and preserve existing permission levels
                                            $filteredPermissions = collect($allModules)
                                                ->filter(function ($module) use ($state) {
                                                    return in_array($module['code'], $state);
                                                })
                                                ->map(function ($module) use ($permissionMap) {
                                                    // If this module already had a permission set, preserve it
                                                    if (isset($permissionMap[$module['code']])) {
                                                        $module['permission'] = $permissionMap[$module['code']];
                                                    }
                                                    return $module;
                                                })
                                                ->values()
                                                ->toArray();
                                                
                                            $set('permissions', $filteredPermissions);
                                        }),
                                ]),

                            Section::make('Permissions')
                                ->schema([
                                    Repeater::make('permissions')
                                        ->schema([
                                            Hidden::make('id'),
                                            Hidden::make('code'),
                                            TextInput::make('name')
                                                ->label('Module')
                                                ->disabled(),
                                            Radio::make('permission')
                                                ->label('Niveau d\'accès')
                                                ->options([
                                                    'viewer' => 'Lecture seule',
                                                    'editor' => 'Éditeur',
                                                    'admin' => 'Admin',
                                                ])
                                                ->required()
                                                ->inline(),
                                        ])
                                        ->addable(false)
                                        ->deletable(false)
                                        ->reorderable(false)
                                        ->default([])
                                        ->columnSpanFull()
                                        ->columns(2),
                                ]),
                        ]),
                        Tabs\Tab::make('Rapport')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                Section::make('Rapports visibles')
                                    ->schema([
                                        Select::make('visible_reports')
                                            ->label('Rapports à afficher')
                                            ->multiple()
                                            ->searchable()
                                            ->helperText('Sélectionnez les rapports que ce profil peut voir')
                                            ->options(function (): array {
                                                $allResources = Filament::getResources();
                                                $groupedResources = collect($allResources)
                                                    ->groupBy(fn ($resource) => $resource::getNavigationGroup() ?: '');

                                                Log::info('Grouped resources by navigation group:', [
                                                    'groups' => $groupedResources->keys()->toArray(),
                                                ]);

                                                $rapportItems = $groupedResources->get('Rapports', collect())
                                                    ->flatMap(function ($resource) {
                                                        $items = $resource::getNavigationItems();
                                                        usort($items, fn ($a, $b) => $a->getSort() <=> $b->getSort());
                                                        return $items;
                                                    });

                                                if ($rapportItems->isNotEmpty()) {
                                                    Log::info('Found "Rapports" group with items:', [
                                                        'items' => $rapportItems,
                                                    ]);
                                                    return $rapportItems->mapWithKeys(function ($item) {
                                                        $label = $item->getLabel();
                                                        return [$label => $label];
                                                    })->toArray();
                                                }

                                                return [];
                                            }),
                                    ]),
                            ]),
                    Tabs\Tab::make('Véhicules')
                        ->icon('heroicon-o-truck')
                        ->schema([
                            Section::make('Véhicules assignés')
                                ->schema([
                                    Checkbox::make('select_all_vehicles')
                                        ->label('Sélectionner tous les véhicules')
                                        ->live()
                                        ->afterStateUpdated(function ($state, callable $set) {
                                            if ($state) {
                                                // If checked, get all vehicle IDs
                                                $allVehicleIds = Vehicle::where('company_account_id', Auth::user()->company_account_id)
                                                    ->where('is_active', true)
                                                    ->pluck('id')
                                                    ->toArray();
                                                
                                                $set('vehicles', $allVehicleIds);
                                            } else {
                                                // If unchecked, clear selection
                                                $set('vehicles', []);
                                            }
                                        })
                                        ->dehydrated(false), // Don't save this field to the database
                                        
                                    Select::make('vehicles')
                                        ->label('Véhicules')
                                        ->multiple()
                                        ->searchable()
                                        ->helperText('Sélectionnez les véhicules assignés à ce profil')
                                        ->options(
                                            Vehicle::orderBy('plate_number')
                                                ->where('company_account_id', Auth::user()->company_account_id)
                                                ->where('is_active', true)
                                                ->pluck('plate_number', 'id')
                                                ->toArray()
                                        ),
                                ]),
                        ]),
                ])->columnSpanFull(),
        ]);
    }

    /**
     * This method is called to fill the form on "edit".
     */
    public static function fillForm(Form $form, $record): Form 
    {
        if (!$record) {
            return $form;
        }

        Log::info('Filling form for profile', ['profile_id' => $record->id]);

        // Load modules from company subscription
        $companyId = Auth::user()->companyAccount->company_id;
        $modules = static::getModulesForCompany($companyId);

        // Format existing permissions
        $formattedPermissions = [];
        $existingPermissions = $record->permissions ?? [];
        $selectedModules = []; // For tracking selected module codes

        foreach ($modules as $module) {
            $existing = collect($existingPermissions)->first(function ($item) use ($module) {
                return ($item['module_id'] ?? null) == $module->id
                    || ($item['module_code'] ?? null) == $module->code;
            });
            
            // If this module exists in permissions, add it to selected modules
            if ($existing) {
                $selectedModules[] = $module->code;
                
                $formattedPermissions[] = [
                    'id' => $module->id,
                    'code' => $module->code,
                    'name' => $module->name,
                    'permission' => $existing['permission'] ?? 'viewer',
                ];
            }
        }

        // Fill the form with previously selected modules and their permissions
        $form->fill([
            'profile_name' => $record->profile_name,
            'company_account_id' => $record->company_account_id,
            'is_manager' => $record->is_manager,
            'selected_modules' => $selectedModules,
            'permissions' => $formattedPermissions,
            'vehicles' => $record->vehicles,
        ]);

        return $form;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('profile_name')
                    ->label('Nom du Profil')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_manager')
                    ->label('Manager')
                    ->boolean()
                    ->sortable(),

                Tables\Columns\TextColumn::make('users_count')
                    ->label('Utilisateurs')
                    ->counts('users')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_manager')
                    ->label('Manager'),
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
            'index' => Pages\ListProfiles::route('/'),
            'create' => Pages\CreateProfile::route('/create'),
            'edit' => Pages\EditProfile::route('/{record}/edit'),
        ];
    }

    /**
     * Load modules for the current company's subscription.
     */
    protected static function getModulesForCompany(?string $companyId): Collection
    {
        if (!$companyId) {
            return collect();
        }

        $subscription = Subscription::where('company_id', $companyId)
            ->first();

        if (!$subscription) {
            Log::warning('No subscription found for company ID:', ['companyId' => $companyId]);
            return collect();
        }

        $packageModuleIds = \App\Models\PackageModules::where('package_id', $subscription->package_id)
            ->pluck('module_id')
            ->toArray();

        return Module::whereIn('id', $packageModuleIds)->get();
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