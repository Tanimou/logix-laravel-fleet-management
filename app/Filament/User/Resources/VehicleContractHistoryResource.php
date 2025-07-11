<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\VehicleContractHistoryResource\Pages;
use App\Models\ActionLogs;
use App\Models\VehicleContract;
use App\Models\Fleet;
use Carbon\Carbon;
use App\Models\CompanyAccount;
use App\Enums\ContractTypeEnum;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\HtmlString;

class VehicleContractHistoryResource extends Resource
{
    protected static ?string $model = ActionLogs::class;


    public static function getPluralModelLabel(): string
    {
        return 'Historique des contrats de véhicules';
    }
    public static function getNavigationIcon(): ?string
    {
        $user = Auth::user();
        $companyAccount = CompanyAccount::find($user->company_account_id);
        $company = $companyAccount ? $companyAccount->company : null;

        if ($company && $company->contract_type === ContractTypeEnum::MANAGEMENT) {
            return 'heroicon-o-clock';
        }

        return null;
    }
    public static function getNavigationGroup(): ?string
    {
        $user = Auth::user();
        $companyAccount = CompanyAccount::find($user->company_account_id);
        $company = $companyAccount ? $companyAccount->company : null;

        if ($company && $company->contract_type === ContractTypeEnum::MANAGEMENT) {
            return 'Gestion de flotte';
        }

        return null;
    }
        public static function getNavigationLabel(): string
    {
        $user = Auth::user();
        $companyAccount = CompanyAccount::find($user->company_account_id);
        $company = $companyAccount ? $companyAccount->company : null;

        if ($company && $company->contract_type === ContractTypeEnum::MANAGEMENT) {
            return 'Historique de contrat de véhicules';
        }

        // Return a default label if not MANAGEMENT to satisfy return type
        return '';
    }
        public static function getNavigationSort(): ?int
    {
        $user = Auth::user();
        $companyAccount = CompanyAccount::find($user->company_account_id);
        $company = $companyAccount ? $companyAccount->company : null;

        if ($company && $company->contract_type === ContractTypeEnum::MANAGEMENT) {
            return 40;
        }

        return null;
    }
    // Set this resource to be read-only
    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('timestamp', 'desc')
            ->columns([
                TextColumn::make('timestamp')
                    ->label('Date & Heure')
                    ->dateTime()
                    ->sortable(),

                TextColumn::make('contract_title')
                    ->label('Titre du Contrat')
                    ->getStateUsing(function ($record) {
                        $contract = VehicleContract::find($record->resource_id);
                        return $contract ? $contract->title : 'Contrat Inconnu';
                    })
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereIn('resource_id', 
                            VehicleContract::where('title', 'like', "%{$search}%")->pluck('id')
                        );
                    }),

                TextColumn::make('action_type')
                    ->label('Action')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->color(fn (string $state): string => match ($state) {
                        'Creation' => 'success',
                        'update' => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('user_id')
                    ->label('User')
                    ->getStateUsing(function ($record) {
                        $user = Auth::user();
                        return $user->id === $record->user_id ? 'You' : $record->user->full_name;
                    })
                    ->searchable(),

                TextColumn::make('description')
                    ->label('Details')
                    ->limit(50)
                    ->tooltip(function ($record): string {
                        return $record->description;
                    }),
                    
                TextColumn::make('contract_status')
                    ->label('Status du contrat')
                    ->badge()
                    ->getStateUsing(function ($record) {
                        $contract = VehicleContract::find($record->resource_id);
                        return $contract ? ucfirst($contract->status) : 'Inconnu';
                    })
                    ->color(function ($record) {
                        $contract = VehicleContract::find($record->resource_id);
                        if (!$contract) return 'gray';
                        
                        return match ($contract->status) {
                            'active' => 'success',
                            'inactive' => 'danger',
                            'draft' => 'info',
                            'expired' => 'gray',
                            default => 'warning',
                        };
                    }),
                    
                TextColumn::make('vehicle_count')
                    ->label('Nombre de véhicule')
                    ->getStateUsing(function ($record) {
                        $contract = VehicleContract::find($record->resource_id);
                        if (!$contract) return '0';
                        
                        $fleet = Fleet::where('vehicle_contract_id', $contract->id)->first();
                        return $fleet ? count($fleet->vehicle_ids) : '0';
                    }),
            ])
            ->filters([
                SelectFilter::make('action_type')
                    ->label('Type d\'action')
                    ->options([
                        'Creation' => 'Création',
                        'update' => 'Mise à jour',
                    ]),
                    
                Filter::make('created_at')
                    ->form([
                        DatePicker::make('date_from'),
                        DatePicker::make('date_to'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['date_from'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereDate('timestamp', '>=', $date),
                            )
                            ->when(
                                $data['date_to'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereDate('timestamp', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): ?string {
                        if (!($data['date_from'] ?? null) && !($data['date_to'] ?? null)) {
                            return null;
                        }
                        
                        $from = isset($data['date_from']) ? Carbon::parse($data['date_from'])->toFormattedDateString() : 'Start';
                        $to = isset($data['date_to']) ? Carbon::parse($data['date_to'])->toFormattedDateString() : 'End';
                        
                        return 'Date Range: ' . $from . ' to ' . $to;
                    }),
                    
                Filter::make('contract')
                    ->form([
                        TextInput::make('contract_search')
                            ->label('Titre de contrat'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (empty($data['contract_search'])) {
                            return $query;
                        }
                        
                        $searchTerm = $data['contract_search'];
                        $contractIds = VehicleContract::where('title', 'like', "%{$searchTerm}%")
                            ->pluck('id')
                            ->toArray();
                            
                        return $query->whereIn('resource_id', $contractIds);
                    })
                    ->indicateUsing(function (array $data): ?string {
                        return $data['contract_search'] ?? null ? 'Contract: ' . $data['contract_search'] : null;
                    }),
                
                Filter::make('user')
                    ->form([
                        TextInput::make('user_search')
                            ->label('User Name'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when($data['user_search'], function ($query, $search) {
                            $query->whereHas('user', function ($q) use ($search) {
                                $q->where('full_name', 'like', "%{$search}%");
                            });
                        });
                    })
                    ->indicateUsing(function (array $data): ?string {
                        return $data['user_search'] ?? null ? 'User: ' . $data['user_search'] : null;
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('Voir les détails')
                    ->icon('heroicon-o-eye')
                    ->color('primary')
                    ->modalHeading(fn($record) => 'Historique du contrat : ' . (VehicleContract::find($record->resource_id)?->title ?? 'Contrat Inconnu'))
                    ->modalWidth('4xl')
                    ->modalContent(function ($record) {
                        $contract = VehicleContract::find($record->resource_id);
                        if (!$contract) {
                            return new HtmlString('
                                <div class="p-6 flex items-center space-x-4 bg-danger-50 text-danger-700 dark:bg-danger-800/50 dark:text-danger-300 rounded-lg border-l-4 border-danger-500">
                                    <svg class="h-10 w-10 flex-shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <line x1="12" y1="8" x2="12" y2="12"></line>
                                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                                    </svg>
                                    <div>
                                        <h3 class="font-medium text-lg">Contract Not Found</h3>
                                        <p>The contract referenced in this history record no longer exists in the system.</p>
                                    </div>
                                </div>
                            ');
                        }
                        
                        $fleet = Fleet::where('vehicle_contract_id', $contract->id)->first();
                        $vehicleIds = $fleet ? $fleet->vehicle_ids : [];
                        
                        // Format timestamp
                        $timestamp = $record->timestamp instanceof \Carbon\Carbon 
                            ? $record->timestamp->format('Y-m-d H:i:s')
                            : (is_string($record->timestamp) ? $record->timestamp : 'Unknown');
                            
                        // Build the HTML content
                        $html = '<div class="space-y-6">';
                        
                        // Status badge with appropriate styling
                        $statusColorClass = match ($contract->status) {
                            'active' => 'bg-success-100 text-success-800 border-success-300 dark:bg-success-900/30 dark:text-success-300 dark:border-success-600',
                            'inactive' => 'bg-danger-100 text-danger-800 border-danger-300 dark:bg-danger-900/30 dark:text-danger-300 dark:border-danger-600',
                            'draft' => 'bg-info-100 text-info-800 border-info-300 dark:bg-info-900/30 dark:text-info-300 dark:border-info-600',
                            'expired' => 'bg-gray-100 text-gray-800 border-gray-300 dark:bg-gray-800/60 dark:text-gray-300 dark:border-gray-600',
                            default => 'bg-warning-100 text-warning-800 border-warning-300 dark:bg-warning-900/30 dark:text-warning-300 dark:border-warning-600',
                        };
                        
                        $statusSvg = match ($contract->status) {
                            'active' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4 mr-1.5"><path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zm13.36-1.814a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z" clip-rule="evenodd" /></svg>',
                            'inactive' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4 mr-1.5"><path fill-rule="evenodd" d="M12 2.25c-5.385 0-9.75 4.365-9.75 9.75s4.365 9.75 9.75 9.75 9.75-4.365 9.75-9.75S17.385 2.25 12 2.25zm-1.72 6.97a.75.75 0 10-1.06 1.06L10.94 12l-1.72 1.72a.75.75 0 101.06 1.06L12 13.06l1.72 1.72a.75.75 0 101.06-1.06L13.06 12l1.72-1.72a.75.75 0 10-1.06-1.06L12 10.94l-1.72-1.72z" clip-rule="evenodd" /></svg>',
                            'draft' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4 mr-1.5"><path fill-rule="evenodd" d="M5.625 1.5c-1.036 0-1.875.84-1.875 1.875v17.25c0 1.035.84 1.875 1.875 1.875h12.75c1.035 0 1.875-.84 1.875-1.875V12.75A3.75 3.75 0 0016.5 9h-1.875a1.875 1.875 0 01-1.875-1.875V5.25A3.75 3.75 0 009 1.5H5.625zM7.5 15a.75.75 0 01.75-.75h7.5a.75.75 0 010 1.5h-7.5A.75.75 0 017.5 15zm.75 2.25a.75.75 0 000 1.5H12a.75.75 0 000-1.5H8.25z" clip-rule="evenodd" /><path d="M12.971 1.816A5.23 5.23 0 0114.25 5.25v1.875c0 .207.168.375.375.375H16.5a5.23 5.23 0 013.434 1.279 9.768 9.768 0 00-6.963-6.963z" /></svg>',
                            'expired' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4 mr-1.5"><path fill-rule="evenodd" d="M12 2.25c-5.385 0-9.75 4.365-9.75 9.75s4.365 9.75 9.75 9.75 9.75-4.365 9.75-9.75S17.385 2.25 12 2.25zM12.75 6a.75.75 0 00-1.5 0v6c0 .414.336.75.75.75h4.5a.75.75 0 000-1.5h-3.75V6z" clip-rule="evenodd" /></svg>',
                            default => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4 mr-1.5"><path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd" /></svg>',
                        };
                        
                        // Top section with status badge
                        $html .= '<div class="flex justify-end">';
                        $html .= '<span class="inline-flex items-center px-3 py-1.5 rounded-full text-sm font-medium border ' . $statusColorClass . '">';
                        $html .= $statusSvg . ucfirst($contract->status) . '</span>';
                        $html .= '</div>';
                        
                        // Contract details section
                        $html .= '<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">';
                        $html .= '<div class="flex items-center space-x-3 bg-gray-50 dark:bg-gray-800/60 px-6 py-4 border-b border-gray-200 dark:border-gray-700">';
                        $html .= '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-6 w-6 text-primary-500 dark:text-primary-400">
                              <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                            </svg>';
                        $html .= '<h3 class="text-lg font-medium text-gray-900 dark:text-white">Contract Details</h3>';
                        $html .= '</div>';
                        
                        $html .= '<div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">';
                        
                        // Field definitions with icons
                        $fieldItems = [
                            'title' => [
                                'icon' => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" /></svg>',
                                'label' => 'Title',
                                'value' => htmlspecialchars($contract->title)
                            ],
                            'contract_start_date' => [
                                'icon' => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" /></svg>',
                                'label' => 'Start Date',
                                'value' => $contract->contract_start_date instanceof \Carbon\Carbon 
                                    ? $contract->contract_start_date->format('Y-m-d') 
                                    : (is_string($contract->contract_start_date) ? substr($contract->contract_start_date, 0, 10) : 'Unknown')
                            ],
                            'contract_end_date' => [
                                'icon' => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" /></svg>',
                                'label' => 'End Date',
                                'value' => $contract->contract_end_date instanceof \Carbon\Carbon 
                                    ? $contract->contract_end_date->format('Y-m-d') 
                                    : (is_string($contract->contract_end_date) ? substr($contract->contract_end_date, 0, 10) : 'Unknown')
                            ]
                        ];
                        
                        if ($contract->minimum_amount !== null) {
                            $fieldItems['minimum_amount'] = [
                                'icon' => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>',
                                'label' => 'Minimum Amount',
                                'value' => number_format($contract->minimum_amount, 2)
                            ];
                        }
                        
                        if ($contract->maximum_amount !== null) {
                            $fieldItems['maximum_amount'] = [
                                'icon' => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>',
                                'label' => 'Maximum Amount',
                                'value' => number_format($contract->maximum_amount, 2)
                            ];
                        }
                        
                        foreach ($fieldItems as $field) {
                            $html .= '<div class="flex items-start space-x-3">';
                            $html .= '<div class="mt-0.5 flex-shrink-0"><div class="h-5 w-5 text-gray-400 dark:text-gray-500">' . $field['icon'] . '</div></div>';
                            $html .= '<div class="min-w-0 flex-1">';
                            $html .= '<p class="text-sm font-medium text-gray-500 dark:text-gray-400">' . $field['label'] . '</p>';
                            $html .= '<p class="mt-1 text-base font-medium text-gray-900 dark:text-white truncate">' . $field['value'] . '</p>';
                            $html .= '</div>';
                            $html .= '</div>';
                        }
                        
                        $html .= '</div>';
                        $html .= '</div>';
                        
                        // Change details section with action icon
                        $html .= '<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">';
                        $html .= '<div class="flex items-center space-x-3 bg-gray-50 dark:bg-gray-800/60 px-6 py-4 border-b border-gray-200 dark:border-gray-700">';
                        
                        $actionIcon = match ($record->action_type) {
                            'Creation' => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v6m3-3H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                              </svg>',
                            'update' => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                              </svg>',
                            default => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 7.5V6.108c0-1.135.845-2.098 1.976-2.192.373-.03.748-.057 1.123-.08M15.75 18H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08M15.75 18.75v-1.875a3.375 3.375 0 00-3.375-3.375h-1.5a1.125 1.125 0 01-1.125-1.125v-1.5A3.375 3.375 0 006.375 7.5H5.25m11.9-3.664A2.25 2.25 0 0015 2.25h-1.5a2.25 2.25 0 00-2.25 2.25v1.5m11.9-3.664A2.25 2.25 0 0115 2.25h-1.5a2.25 2.25 0 00-2.25 2.25v1.5m-7.5 0v1.5m0-1.5v1.5m0 0v1.5m0-1.5h1.5m-1.5 0h1.5m0 0h1.5v-1.5m-1.5 1.5h1.5m-1.5 0h1.5" />
                              </svg>'
                        };
                        
                        $html .= '<div class="h-6 w-6 text-primary-500 dark:text-primary-400">' . $actionIcon . '</div>';
                        $html .= '<h3 class="text-lg font-medium text-gray-900 dark:text-white">Change Details</h3>';
                        $html .= '</div>';
                        
                        $html .= '<div class="p-6 space-y-4">';
                        
                        // User info with avatar
                        $html .= '<div class="flex items-center space-x-3 pb-4 border-b border-gray-100 dark:border-gray-700">';
                        $html .= '<div class="h-10 w-10 rounded-full bg-primary-100 dark:bg-primary-900/30 flex items-center justify-center text-primary-700 dark:text-primary-300 font-medium text-lg">'; 
                        $html .= substr($record->user->full_name ?? 'UN', 0, 1);
                        $html .= '</div>';
                        $html .= '<div>';
                        $html .= '<p class="font-medium text-gray-900 dark:text-white">' . htmlspecialchars($record->user->full_name ?? 'Unknown') . '</p>';
                        
                        // Action badge
                        $actionClass = $record->action_type === 'Creation' 
                            ? 'bg-success-100 text-success-800 dark:bg-success-900/30 dark:text-success-400' 
                            : 'bg-warning-100 text-warning-800 dark:bg-warning-900/30 dark:text-warning-400';
                        
                        $actionBadgeIcon = $record->action_type === 'Creation'
                            ? '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-3 w-3 mr-1"><path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z" /></svg>'
                            : '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-3 w-3 mr-1"><path d="M5.433 13.917l1.262-3.155A4 4 0 017.58 9.42l6.92-6.918a2.121 2.121 0 013 3l-6.92 6.918c-.383.383-.84.685-1.343.886l-3.154 1.262a.5.5 0 01-.65-.65z" /><path d="M3.5 5.75c0-.69.56-1.25 1.25-1.25H10A.75.75 0 0010 3H4.75A2.75 2.75 0 002 5.75v9.5A2.75 2.75 0 004.75 18h9.5A2.75 2.75 0 0017 15.25V10a.75.75 0 00-1.5 0v5.25c0 .69-.56 1.25-1.25 1.25h-9.5c-.69 0-1.25-.56-1.25-1.25v-9.5z" /></svg>';
                        
                        $html .= '<span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium ' . $actionClass . '">';
                        $html .= $actionBadgeIcon . ucfirst($record->action_type) . '</span>';
                        $html .= '</div>';
                        $html .= '</div>';
                        
                        // Timestamp and description
                        $html .= '<div class="grid grid-cols-1 md:grid-cols-2 gap-4">';
                        
                        $html .= '<div class="flex items-start space-x-3">';
                        $html .= '<div class="mt-0.5 flex-shrink-0">';
                        $html .= '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 text-gray-400 dark:text-gray-500">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>';
                        $html .= '</div>';
                        $html .= '<div class="min-w-0 flex-1">';
                        $html .= '<p class="text-sm font-medium text-gray-500 dark:text-gray-400">Date & Time</p>';
                        $html .= '<p class="mt-1 text-base text-gray-900 dark:text-white">' . $timestamp . '</p>';
                        $html .= '</div>';
                        $html .= '</div>';
                        
                        $html .= '<div class="flex items-start space-x-3">';
                        $html .= '<div class="mt-0.5 flex-shrink-0">';
                        $html .= '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 text-gray-400 dark:text-gray-500">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                        </svg>';
                        $html .= '</div>';
                        $html .= '<div class="min-w-0 flex-1">';
                        $html .= '<p class="text-sm font-medium text-gray-500 dark:text-gray-400">Description</p>';
                        $html .= '<p class="mt-1 text-base text-gray-900 dark:text-white">' . htmlspecialchars($record->description) . '</p>';
                        $html .= '</div>';
                        $html .= '</div>';
                        
                        $html .= '</div>';
                        
                        
                        // Vehicle count section with better styling
                        if ($fleet && in_array($record->action_type, ['Creation', 'update'])) {
                            $html .= '<div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">';
                            $html .= '<div class="flex items-center space-x-3 bg-gray-50 dark:bg-gray-800/60 px-6 py-4 border-b border-gray-200 dark:border-gray-700">';
                            $html .= '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-6 w-6 text-primary-500 dark:text-primary-400">
                              <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
                            </svg>';
                            $html .= '<h3 class="text-lg font-medium text-gray-900 dark:text-white">Vehicles in Contract</h3>';
                            $html .= '</div>';
                            
                            $html .= '<div class="p-6">';
                            $html .= '<div class="bg-primary-50 dark:bg-primary-900/20 border border-primary-100 dark:border-primary-800 rounded-lg p-4 flex items-center justify-between">';
                            $html .= '<div class="flex items-center">';
                            $html .= '<div class="h-12 w-12 rounded-full bg-primary-100 dark:bg-primary-800/50 flex items-center justify-center text-primary-600 dark:text-primary-300 mr-4">';
                            $html .= '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-6 w-6">
                              <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
                            </svg>';
                            $html .= '</div>';
                            $html .= '<div>';
                            $html .= '<p class="text-sm font-medium text-primary-700 dark:text-primary-300">Total Vehicles</p>';
                            $html .= '<p class="text-2xl font-bold text-primary-800 dark:text-primary-200">' . count($vehicleIds) . '</p>';
                            $html .= '</div>';
                            $html .= '</div>';
                            
                            $vehicleCount = count($vehicleIds);
                            $html .= '<div class="hidden md:block">';
                            $html .= '<svg class="h-24 w-24" viewBox="0 0 100 100">';
                            $html .= '<circle cx="50" cy="50" r="40" fill="none" stroke-width="10" stroke="currentColor" class="text-primary-100 dark:text-primary-800/30" />';
                            $html .= '<circle cx="50" cy="50" r="40" fill="none" stroke-width="10" stroke="currentColor" class="text-primary-500 dark:text-primary-400"
                                   stroke-dasharray="' . (251.2 * ($vehicleCount / 100)) . ' 251.2" 
                                   stroke-dashoffset="0" transform="rotate(-90 50 50)" />';
                            $html .= '<text x="50" y="50" font-size="20" text-anchor="middle" alignment-baseline="middle" fill="currentColor" class="text-primary-700 dark:text-primary-300 font-medium">' . $vehicleCount . '</text>';
                            $html .= '</svg>';
                            $html .= '</div>';
                            
                            $html .= '</div>';
                            $html .= '</div>';
                            $html .= '</div>';
                        }
                        
                        $html .= '</div>';
                        
                        return new HtmlString($html);
                    })
                    ->modalSubmitAction(false),
            ])
            ->bulkActions([]);
    }
    
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVehicleContractHistory::route('/'),
        ];
    }
    
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        
        // Only show logs for the current company account
        $user = Auth::user();
        $query->where('company_account_id', $user->company_account_id);
        
        // Only show vehicle contract logs
        $query->where('resource_type', 'fleet_contract');
        
        return $query;
    }
}