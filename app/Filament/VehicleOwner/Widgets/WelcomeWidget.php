<?php

namespace App\Filament\VehicleOwner\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use App\Models\LeasingContract;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
class WelcomeWidget extends Widget
{
    protected static string $view = 'filament.vehicleowner.widgets.welcome-widget';

    protected int | string | array $columnSpan = 'full';

    // Refresh the widget data every 5 minutes
    protected static ?string $pollingInterval = '300s';

    public function getViewData(): array
    {
        $user = Auth::guard('vehicleowner')->user();
        // Cache key for this user's data
        $cacheKey = "vehicleowner_stats_{$user->id}";
        
        // Cache the data for 5 minutes to improve performance
        $stats = Cache::remember($cacheKey, 300, function () use ($user) {
            return $this->calculateStats($user);
        });

        return [
            'user' => $user,
            'welcome_message' => "Bienvenue, " . ($user->owner_name ?? $user->email ?? 'Propriétaire'),
            'active_contracts_count' => $stats['active_contracts_count'],
            'active_vehicles_count' => $stats['active_vehicles_count'],
        ];
    }

    private function calculateStats($user): array
    {
        $now = Carbon::now();
        
        // Get active leasing contracts count only
        $activeContractsCount = LeasingContract::where('vehicle_owner_id', $user->id)
            ->where('start_date', '<=', $now)
            ->where('end_date', '>=', $now)
            ->count();

        // Count vehicles assigned to active contracts using the one-to-many relationship
        $activeVehiclesCount = LeasingContract::where('vehicle_owner_id', $user->id)
            ->where('start_date', '<=', $now)
            ->where('end_date', '>=', $now)
            ->withCount('vehicles')
            ->get()
            ->sum('vehicles_count');

        return [
            'active_contracts_count' => $activeContractsCount,
            'active_vehicles_count' => $activeVehiclesCount,
        ];
    }

    // Clear cache when contract data might have changed
    public static function clearCache(string $userId): void
    {
        Cache::forget("vehicleowner_stats_{$userId}");
    }
}
