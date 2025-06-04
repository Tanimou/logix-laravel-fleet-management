<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use App\Models\Notification;
use Livewire\WithPagination;

class NotificationsPage extends Page
{
    use WithPagination;

    /* -----------------------------------------------------------------
     |  Filament metadata
     * ---------------------------------------------------------------- */
    protected static ?string $slug           = 'notifications';
    protected static ?string $navigationIcon = 'heroicon-o-bell';
    protected static ?int    $navigationSort = 90;

    /* -----------------------------------------------------------------
     |  Livewire public state
     * ---------------------------------------------------------------- */
    public string $type = 'all';      // alert | notification | reminder | all
    public int    $unreadCount = 0;

    protected array $queryString = [
        'type' => ['except' => 'all'],
        'page' => ['except' => 1],
    ];

    /* -----------------------------------------------------------------
     |  Lifecycle
     * ---------------------------------------------------------------- */
    public function mount(): void
    {
        $this->updateUnreadCount();
    }

    /* -----------------------------------------------------------------
     |  Computed property : notifications list (paginator)
     * ---------------------------------------------------------------- */
    public function getNotificationsProperty()
    {
        return $this->baseQuery()
            ->latest()
            ->paginate(10);   // 10 par page
    }

    /* -----------------------------------------------------------------
     |  Actions
     * ---------------------------------------------------------------- */
    public function markAsRead(string $id): void
    {
        Notification::where('id', $id)
            ->where('target', Auth::id())
            ->update(['is_read' => true]);

        $this->updateUnreadCount();
    }

    /* -----------------------------------------------------------------
     |  Helpers
     * ---------------------------------------------------------------- */
    protected function baseQuery(): Builder
    {
        $user = Auth::user();
        $targetId = $user->is_super_user ? $user->id : $user->profile_id;

        return Notification::query()
            ->where('target', $targetId)
            ->when($this->type !== 'all', fn ($q) => $q->where('notif_type', $this->type));
    }

    public function updateUnreadCount(): void
    {
        $this->unreadCount = $this->baseQuery()
            ->where('is_read', false)
            ->count();
    }

    public function getStats(): array
    {
        $base = $this->baseQuery();

        return [
            'total'  => $base->count(),
            'unread' => (clone $base)->where('is_read', false)->count(),
        ];
    }

    /* -----------------------------------------------------------------
     |  Dynamic view
     * ---------------------------------------------------------------- */
    public function getView(): string
    {
        $candidate = 'filament.pages.notifications.' . $this->type;

        return view()->exists($candidate) ? $candidate : 'filament.pages.notifications';
    }
}
