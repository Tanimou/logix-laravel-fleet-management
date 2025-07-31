<?php

namespace App\Filament\User\Resources\ClaimNoticeResource\Pages;

use App\Filament\User\Resources\ClaimNoticeResource;
use App\Models\ClaimNotice;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions;
use Illuminate\Support\Facades\Auth;

class ListClaimNotices extends ListRecords
{
    protected static string $resource = ClaimNoticeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Nouveau sinistre'),
        ];
    }
    
    public function getTitle(): string
    {
        return 'Gestion des sinistres';
    }
    
    protected function getHeaderWidgets(): array
    {
        return [
            // Could add stats widgets here showing incident overview
        ];
    }
    
    /**
     * Get stats for header cards
     */
    public function getStats(): array
    {
        $user = Auth::user();
        
        if (!$user) {
            return [];
        }
        
        $query = ClaimNotice::query();
        
        if ($user->is_super_user) {
            $query->whereHas('vehicle', function ($q) use ($user) {
                $q->where('company_account_id', $user->company_account_id);
            });
        } else {
            if ($user->profile && $user->profile->vehicles) {
                $query->whereIn('vehicle_id', $user->profile->vehicles);
            } else {
                return [];
            }
        }
        
        $openCount = (clone $query)->where('status', ClaimNotice::STATUS_OPEN)->count();
        $resolvedCount = (clone $query)->where('status', ClaimNotice::STATUS_RESOLVED)->count();
        $totalCount = $query->count();
        
        return [
            'open' => $openCount,
            'resolved' => $resolvedCount,
            'total' => $totalCount,
        ];
    }
}
