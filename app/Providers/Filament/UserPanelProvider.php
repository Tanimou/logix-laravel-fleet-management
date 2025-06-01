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
            ])
            // Configure navigation based on user permissions
            ->navigation(function (NavigationBuilder $builder): NavigationBuilder {
                $user = Auth::user();
                
                // If user is not logged in yet (during auth process)
                if (!$user) {
                    return $builder;
                }
                
                // Always add non-module specific items
                $baseItems = [];
                
                // Only show settings group for super users
                $groups = [];
                
                if ($user->is_super_user) {
                    // For super users, get all navigation groups
                    // We need to rebuild them from resources since we can't get existing navigation directly
                    $allResources = Filament::getResources();
                    $groupedResources = collect($allResources)->groupBy(function ($resource) {
                        return $resource::getNavigationGroup() ?: '';
                    });
                    
                    foreach ($groupedResources as $groupName => $resources) {
                        $items = [];
                        foreach ($resources as $resource) {
                            $items = array_merge($items, $resource::getNavigationItems());
                        }
                        
                        if ($groupName) {
                            $groups[] = NavigationGroup::make($groupName)
                                ->items($items);
                        } else {
                            $baseItems = array_merge($baseItems, $items);
                        }
                    }
                    
                    // Add dashboard item
                    $baseItems[] = NavigationItem::make('Dashboard')
                        ->icon('heroicon-o-home')
                        ->isActiveWhen(fn (): bool => request()->routeIs('filament.user.pages.dashboard'))
                        ->url(route('filament.user.pages.dashboard'));
                } else {
                    // For regular users, filter navigation based on profile permissions
                    $allowedModules = $this->getAllowedModules($user);
                    
                    // Module-specific navigation groups
                    if (in_array('suivi_vehicles', $allowedModules) || 
                        in_array('gestion_de_flottes', $allowedModules)) {
                        $groups[] = NavigationGroup::make('Gestion de flotte')
                            ->items($this->getResourceItemsByGroup('Gestion de flotte'));
                    }
                    
                    if (in_array('driver_management', $allowedModules) || 
                        in_array('gestion_conducteur', $allowedModules)) {
                        $groups[] = NavigationGroup::make('Gestion de conducteurs')
                            ->items($this->getResourceItemsByGroup('Gestion de conducteurs'));
                    }
                    
                    if (in_array('maintenance_management', $allowedModules) || 
                        in_array('plannification_maintenance', $allowedModules)) {
                        $groups[] = NavigationGroup::make('Gestion des maintenances')
                            ->items($this->getResourceItemsByGroup('Gestion des maintenances'));
                    }

                    if(in_array('gestion_assurance', $allowedModules) || 
                        in_array('insurance_management', $allowedModules)) {
                        $groups[] = NavigationGroup::make('Gestion des assurances')
                            ->items($this->getResourceItemsByGroup('Gestion d\'assurances'));
                    }

                    if (in_array('gestion_incidents', $allowedModules) || 
                        in_array('claims_management', $allowedModules)) {
                        $groups[] = NavigationGroup::make('Gestion des sinistres')
                            ->items($this->getResourceItemsByGroup('Gestion de sinistres'));
                    }

                    // Add dashboard item
                    $baseItems[] = NavigationItem::make('Dashboard')
                        ->icon('heroicon-o-home')
                        ->isActiveWhen(fn (): bool => request()->routeIs('filament.user.pages.dashboard'))
                        ->url(route('filament.user.pages.dashboard'));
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