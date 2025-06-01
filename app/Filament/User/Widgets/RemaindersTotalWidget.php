<?php

namespace App\Filament\User\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use App\Models\Remainder;
use Illuminate\Support\Facades\Auth;
use Filament\Widgets\StatsOverviewWidget\Stat;

class RemaindersTotalWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $user = Auth::user();
        $query = Remainder::query();
        
        if ($user && $user->company_account_id) {
            $query->where('company_account_id', $user->company_account_id);
        }
        
        $totalRemainders = $query->where('status', 'unpaid')->sum('amount');
        
        return [
            Stat::make('Total Reliquats', number_format($totalRemainders, 0, ',', ' ') . ' FCFA')
                ->description('Montant total des reliquats non payés')
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('warning'),
        ];
    }
}
