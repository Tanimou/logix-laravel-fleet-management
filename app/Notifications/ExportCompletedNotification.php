<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ExportCompletedNotification extends Notification
{
    use Queueable;

    public bool $success;
    public array $data;

    /**
     * Create a new notification instance.
     */
    public function __construct(bool $success, array $data = [])
    {
        $this->success = $success;
        $this->data = $data;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification for database storage.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'export_completed',
            'success' => $this->success,
            'data' => $this->data,
            'message' => $this->success 
                ? '✅ Export Excel terminé avec succès!'
                : '❌ Erreur lors de l\'export Excel',
            'details' => $this->success
                ? sprintf(
                    'Fichier: %s<br>Période: %s<br>Prêt à télécharger',
                    $this->data['filename'] ?? 'fichier.xlsx',
                    $this->data['period'] ?? 'Non définie'
                )
                : ('Erreur: ' . ($this->data['error'] ?? 'Erreur inconnue'))
        ];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}
