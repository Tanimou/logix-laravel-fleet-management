<?php

namespace App\Providers\Filament;
use Livewire\Livewire; 
use App\Filament\User\Pages\Auth\Login;
use App\Filament\User\Pages\Auth\SetupPassword;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Widgets;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationBuilder;
use App\Filament\User\Widgets\CompanyInfoWidget;
use App\Filament\User\Pages\Dashboard;
use App\Filament\User\Widgets\DashboardStatsWidget;
use App\Filament\User\Widgets\PaymentTrendsChartWidget;
use Illuminate\Support\Facades\Auth;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use App\Livewire\NotificationBell;
use App\Filament\Pages\NotificationsPage;

class UserPanelProvider extends PanelProvider
{
    public function boot(): void
    {
        Livewire::component('notification-bell', \App\Livewire\NotificationBell::class);
        Livewire::component('app.filament.user.widgets.remainders-total-widget', \App\Filament\User\Widgets\RemaindersTotalWidget::class);
    }
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('user')
            ->path('user')
            ->login(Login::class)
            ->passwordReset(SetupPassword::class)
            ->colors([
                'primary' => Color::Blue,
                'secondary' => Color::Teal,
            ])
            ->brandName('Logix')
            ->discoverResources(in: app_path('Filament/User/Resources'), for: 'App\\Filament\\User\\Resources')
            ->discoverPages(in: app_path('Filament/User/Pages'), for: 'App\\Filament\\User\\Pages')
            ->pages([
                NotificationsPage::class,
            ])

            ->pages([
            Dashboard::class,
            ])
            ->widgets([
                Widgets\AccountWidget::class,
                CompanyInfoWidget::class,
                DashboardStatsWidget::class,
                PaymentTrendsChartWidget::class,
            ])
            // Configure navigation based on user permissions
            ->navigation(function (NavigationBuilder $builder): NavigationBuilder {
                $user = Auth::user();
                
                // If user is not logged in yet (during auth process)
                if (!$user) {
                    return $builder;
                }
                
                // Always add non-module specific items
                $baseItems = [
                    NavigationItem::make('Dashboard')
                        ->icon('heroicon-o-home')
                        ->isActiveWhen(fn (): bool => request()->routeIs('filament.user.pages.dashboard'))
                        ->url(route('filament.user.pages.dashboard'))
                        ->sort(0), // Ensure Dashboard is always first
                ];
                
                $groups = [];
                $allowedModules = $this->getAllowedModules($user);

                $moduleGroupMapping = [
                    'gestion_de_flottes' => ['group' => 'Gestion de flotte', 'sort' => 1],
                    'suivi_vehicles' => ['group' => 'Gestion de flotte', 'sort' => 1],
                    'gestion_conducteur' => ['group' => 'Gestion de conducteurs', 'sort' => 2],
                    'driver_management' => ['group' => 'Gestion de conducteurs', 'sort' => 2],
                    'plannification_maintenance' => ['group' => 'Gestion des maintenances', 'sort' => 3],
                    'maintenance_management' => ['group' => 'Gestion des maintenances', 'sort' => 3],
                    'gestion_assurance' => ['group' => 'Gestion d\'assurances', 'sort' => 4],
                    'insurance_management' => ['group' => 'Gestion d\'assurances', 'sort' => 4],
                    'gestion_incidents' => ['group' => 'Gestion de sinistres', 'sort' => 5],
                    'claims_management' => ['group' => 'Gestion de sinistres', 'sort' => 5],
                ];

                $definedGroups = [];

                if ($user->is_super_user) {
                    // For super users, get all navigation groups and sort them
                    $allResources = Filament::getResources();
                    $groupedResources = collect($allResources)->groupBy(function ($resource) {
                        return $resource::getNavigationGroup() ?: '';
                    });

                    $tempGroups = [];
                    foreach ($groupedResources as $groupName => $resources) {
                        $items = [];
                        foreach ($resources as $resource) {
                            $items = array_merge($items, $resource::getNavigationItems());
                        }
                        
                        if ($groupName) {
                            // Determine sort order for super_user based on predefined mapping or a default
                            $sortOrder = 100; // Default for groups not in mapping
                            if ($groupName === 'Gestion de flotte') $sortOrder = 1;
                            elseif ($groupName === 'Gestion de conducteurs') $sortOrder = 2;
                            elseif ($groupName === 'Gestion des maintenances') $sortOrder = 3;
                            elseif ($groupName === 'Gestion d\'assurances') $sortOrder = 4;
                            elseif ($groupName === 'Gestion de sinistres') $sortOrder = 5;
                            elseif ($groupName === 'Paramètres') $sortOrder = 6;
                            
                            $tempGroups[$groupName] = NavigationGroup::make($groupName)
                                ->items($items)
                                ->collapsible() // Make groups collapsible
                                ->collapsed(true); // Default to expanded
                            $definedGroups[$groupName] = $sortOrder; // Store sort order
                        } else {
                            $baseItems = array_merge($baseItems, $items);
                        }
                    }
                    // Sort groups by their defined order
                    uksort($tempGroups, function ($a, $b) use ($definedGroups) {
                        return $definedGroups[$a] <=> $definedGroups[$b];
                    });
                    $groups = array_values($tempGroups);

                } else {
                    // For regular users, filter navigation based on profile permissions
                    foreach ($moduleGroupMapping as $module => $details) {
                        if (in_array($module, $allowedModules)) {
                            if (!isset($definedGroups[$details['group']])) {
                                $groups[] = NavigationGroup::make($details['group'])
                                    ->items($this->getResourceItemsByGroup($details['group']))
                                    ->collapsible() // Make groups collapsible
                                    ->collapsed(false); // Default to expanded
                                $definedGroups[$details['group']] = $details['sort'];
                            }
                        }
                    }
                    // Add Settings group if user has settings module permission
                    if (in_array('settings_management', $allowedModules) || in_array('parametrage_general', $allowedModules)) {
                         if (!isset($definedGroups['Paramètres'])) {
                            $groups[] = NavigationGroup::make('Paramètres')
                                ->items($this->getResourceItemsByGroup('Paramètres'))
                                ->collapsible()
                                ->collapsed(false);
                            $definedGroups['Paramètres'] = 6;
                         }
                    }


                    // Sort groups by their defined order
                    usort($groups, function ($a, $b) use ($definedGroups) {
                        return $definedGroups[$a->getLabel()] <=> $definedGroups[$b->getLabel()];
                    });
                }
                
                // Return the builder with filtered groups
                return $builder
                    ->items($baseItems)
                    ->groups($groups);
            })
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->renderHook(
                'panels::sidebar.footer',
                fn (): string => view('filament.user.profile-footer', [
                    'user' => Auth::user(),
                ])->render(),
            )
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->sidebarCollapsibleOnDesktop()
            ->renderHook(
                'panels::auth.login.form.after',
                fn () => view('filament.user.login-footer'),
            )
            ->renderHook(
                'panels::user-menu.before',
                // Monte le composant
                fn () => Livewire::mount('notification-bell'),
            )            
            ->authMiddleware([
                Authenticate::class,
            ])
            ->authGuard('web');
    }
    
    /**
     * Get allowed module codes from user profile
     */
    protected function getAllowedModules($user): array
    {
        if (!$user) {
            return [];
        }
        
        // Get the user's profile
        $profile = $user->profile;
        if (!$profile || empty($profile->permissions)) {
            return [];
        }
        
        // Extract module codes from profile permissions
        return collect($profile->permissions)
            ->pluck('module_code')
            ->toArray();
    }
    
    /**
     * Get navigation items belonging to a specific group
     */
    protected function getResourceItemsByGroup(string $groupName): array
    {
        // Get all navigation items
        $allItems = collect(Filament::getResources())
            ->filter(function ($resource) use ($groupName) {
                // Check if the resource belongs to the specified navigation group
                $resourceGroupName = $resource::getNavigationGroup();
                return $resourceGroupName === $groupName;
            })
            ->map(function ($resource) {
                // Get navigation items for this resource
                return $resource::getNavigationItems();
            })
            ->flatten(1)
            ->toArray();
            
        return $allItems;
    }
}