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
    /**
     * Boot any application services.
     *
     * @return void
     */
    public function boot(): void
    {
        Livewire::component('notification-bell', NotificationBell::class);
        Livewire::component('app.filament.user.widgets.remainders-total-widget', \App\Filament\User\Widgets\RemaindersTotalWidget::class);
    }

    /**
     * Configure the User panel.
     *
     * @param Panel $panel
     * @return Panel
     */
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
                
                $baseItems = $this->getBaseNavigationItems();
                $groups = [];
                $allowedModules = $this->getAllowedModules($user);
                $definedGroups = [];

                if ($user->is_super_user) {
                    $groups = $this->buildSuperUserNavigationGroups($definedGroups);
                } else {
                    $groups = $this->buildStandardUserNavigationGroups($allowedModules, $definedGroups);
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
                fn () => Livewire::mount('notification-bell'),
            )            
            ->authMiddleware([
                Authenticate::class,
            ])
            ->authGuard('web');
    }
    
    /**
     * Get base navigation items that appear at the top level for all users.
     *
     * @return array
     */
    protected function getBaseNavigationItems(): array
    {
        return [
            NavigationItem::make('Dashboard')
                ->icon('heroicon-o-home')
                ->isActiveWhen(fn (): bool => request()->routeIs('filament.user.pages.dashboard'))
                ->url(route('filament.user.pages.dashboard'))
                ->sort(0), // Ensure Dashboard is always first
        ];
    }
    
    /**
     * Get zone management navigation items to be included in the Settings group.
     *
     * @return array
     */
    protected function getZoneManagementItems(): array
    {
        // These items are now managed through Filament Pages
        return [];
    }
    
    /**
     * Build navigation groups for super users who have access to all functionality.
     *
     * @param array $definedGroups Reference array to track defined groups
     * @return array
     */
    protected function buildSuperUserNavigationGroups(array &$definedGroups): array
    {
        // For super users, get all navigation groups and sort them
        $allResources = Filament::getResources();
        $groupedResources = collect($allResources)->groupBy(function ($resource) {
            return $resource::getNavigationGroup() ?: '';
        });

        $tempGroups = [];
        $baseItems = [];
        
        // Map group names to sort orders for consistent ordering
        $groupSortMap = [
            'Gestion de flotte' => 1,
            'Gestion de conducteurs' => 2,
            'Gestion des maintenances' => 3,
            'Gestion d\'assurances' => 4,
            'Gestion de sinistres' => 5,
            'Paramètres' => 6,
        ];

        foreach ($groupedResources as $groupName => $resources) {
            $items = [];
            foreach ($resources as $resource) {
                $items = array_merge($items, $resource::getNavigationItems());
            }
            
            if ($groupName) {
                // Determine sort order from map or use default (100)
                $sortOrder = $groupSortMap[$groupName] ?? 100;
                
                // Add zone management items directly to the Parameters group
                // if ($groupName === 'Paramètres') {
                //     $items[] = NavigationItem::make('Zones de Stationnement')
                //         ->url('/user/settings/parking-zones')
                //         ->icon('heroicon-o-map-pin')
                //         ->sort(10)
                //         ->isActiveWhen(fn(): bool => request()->routeIs('filament.user.pages.settings/parking-zones'));
                        
                //     $items[] = NavigationItem::make('Zones de Travail')
                //         ->url('/user/settings/working-zones')
                //         ->icon('heroicon-o-globe-europe-africa')
                //         ->sort(11)
                //         ->isActiveWhen(fn(): bool => request()->routeIs('filament.user.pages.settings/working-zones'));
                // }
                
                $tempGroups[$groupName] = NavigationGroup::make($groupName)
                    ->items($items)
                    ->collapsible()
                    ->collapsed(true);
                    
                $definedGroups[$groupName] = $sortOrder;
            } else {
                // Items without a group go to base items
                $baseItems = array_merge($baseItems, $items);
            }
        }
        
        // Sort groups by their defined order
        uksort($tempGroups, function ($a, $b) use ($definedGroups) {
            return $definedGroups[$a] <=> $definedGroups[$b];
        });
        
        return array_values($tempGroups);
    }
    
    /**
     * Build navigation groups for regular users based on their module permissions.
     *
     * @param array $allowedModules Modules the user has access to
     * @param array $definedGroups Reference array to track defined groups
     * @return array
     */
    protected function buildStandardUserNavigationGroups(array $allowedModules, array &$definedGroups): array
    {
        $groups = [];
        
        // Map modules to groups and their sort order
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

        // Add groups for allowed modules
        foreach ($moduleGroupMapping as $module => $details) {
            if (in_array($module, $allowedModules)) {
                if (!isset($definedGroups[$details['group']])) {
                    $groups[] = NavigationGroup::make($details['group'])
                        ->items($this->getResourceItemsByGroup($details['group']))
                        ->collapsible()
                        ->collapsed(false);
                    $definedGroups[$details['group']] = $details['sort'];
                }
            }
        }
        
        // Add settings group for all users with zone management
        //$this->addSettingsGroupToNavigation($groups, $definedGroups, $allowedModules);
        
        // Sort groups by their defined order
        usort($groups, function ($a, $b) use ($definedGroups) {
            return $definedGroups[$a->getLabel()] <=> $definedGroups[$b->getLabel()];
        });
        
        return $groups;
    }
    
    /**
     * Add Settings group to the navigation with appropriate items based on permissions.
     *
     * @param array $groups Navigation groups array to append to
     * @param array $definedGroups Reference array tracking defined groups
     * @param array $allowedModules Modules the user has access to
     * @return void
     */
    protected function addSettingsGroupToNavigation(array &$groups, array &$definedGroups, array $allowedModules): void 
    {
        if (!isset($definedGroups['Paramètres'])) {
            // Get settings items if user has permission, otherwise start with empty array
            $settingsItems = in_array('settings_management', $allowedModules) || 
                             in_array('parametrage_general', $allowedModules)
                ? $this->getResourceItemsByGroup('Paramètres')
                : [];
            
            // Always add zone management items
            $settingsItems[] = NavigationItem::make('Zones de Stationnement')
                ->url('/user/settings/parking-zones')
                ->icon('heroicon-o-map-pin')
                ->sort(10)
                ->isActiveWhen(fn(): bool => request()->routeIs('filament.user.pages.settings/parking-zones'));
                
            $settingsItems[] = NavigationItem::make('Zones de Travail')
                ->url('/user/settings/working-zones')
                ->icon('heroicon-o-globe-europe-africa')
                ->sort(11)
                ->isActiveWhen(fn(): bool => request()->routeIs('filament.user.pages.settings/working-zones'));
            
            $groups[] = NavigationGroup::make('Paramètres')
                ->items($settingsItems)
                ->collapsible()
                ->collapsed(false);
                
            $definedGroups['Paramètres'] = 6;
        }
    }
    
    /**
     * Get allowed module codes from user profile.
     *
     * @param mixed $user The authenticated user
     * @return array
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
     * Get navigation items belonging to a specific group.
     *
     * @param string $groupName The name of the navigation group
     * @return array
     */
    protected function getResourceItemsByGroup(string $groupName): array
    {
        // Get all navigation items
        return collect(Filament::getResources())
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
    }
}