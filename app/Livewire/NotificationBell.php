<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;

class NotificationBell extends Component
{
    public $totalCount = 0;
    public $notifications = [];
    
    protected $listeners = ['echo:notifications,NotificationCreated' => 'updateNotifications'];

    public function mount()
    {
        $this->loadNotifications();
    }

    public function loadNotifications()
    {
        $user = Auth::user();
        
        $notificationTypes = [
            'alert' => 'Alertes',
            'notification' => 'Notifications',
            'reminder' => 'Rappels'
        ];

        // Determine target id based on user role
        $targetId = $user->is_super_user ? $user->id : $user->profile_id;

        $this->notifications = collect($notificationTypes)->mapWithKeys(function($label, $type) use ($targetId) {
            $count = Notification::where('target', $targetId)
            ->where('notif_type', $type)
            ->where('is_read', false)
            ->count();

            return [$type => compact('count', 'label')];
        })->all();
        $this->totalCount = collect($this->notifications)->sum('count');
    }

    public function updateNotifications()
    {
        $this->loadNotifications();
    }

    public function render()
    {
        return view('livewire.notification-bell');
    }
}
