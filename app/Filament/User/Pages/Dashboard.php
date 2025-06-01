<?php

namespace App\Filament\User\Pages;

use App\Filament\User\Widgets\CompanyInfoWidget;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Support\Facades\Auth;
class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-home';

    public function getTitle(): string
    {
        $user = Auth::user();
        $companyName = $user->companyAccount->company->name ?? 'Your Company';
        
        return "Welcome to $companyName Dashboard";
    }

    protected function getHeaderWidgets(): array
    {
        return [
            //CompanyInfoWidget::class,
        ];
    }
}