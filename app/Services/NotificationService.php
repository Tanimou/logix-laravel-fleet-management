<?php

namespace App\Services;

use App\Models\Notification;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Support\Facades\Auth;

class NotificationService
{
    /**
     * Send a notification and register it in the database.
     *
     * @param int $userId
     * @param string $title
     * @param string $body
     * @param string|null $category
     * @param string|null $type
     * @return void
     */
    public static function sendNotification($target, $title, $body, $company_account_id = null, $recipient_id = null, $category = null, $notif_type = null)
    {
    
    
        // Register in the notifications table
        Notification::create([
            'target' => $target,
            'title' => $title,
            'body' => $body,
            'category' => $category,
            'notif_type' => $notif_type,
            'company_account_id' => $company_account_id,
            'recipient_id' => $recipient_id,
            'is_read' => false,
            'is_triggered' => true
        ]);

        // Send Filament notification (if the user is the current user)
    
            FilamentNotification::make()
                ->title($title)
                ->body($body)
                ->{$notif_type === 'notification' || $notif_type === 'reminder' ? 'warning' : ($notif_type === 'alert' ? 'danger' : 'success')}()
                ->send();
        
    }
}