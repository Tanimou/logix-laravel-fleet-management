<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DriverPasswordNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private string $password,
        private string $driverFullName
    ) {
        $this->queue = 'emails';
        $this->connection = 'database';
    }

    public int $tries = 3;
    public int $timeout = 30;

    public function via($notifiable): array
    {
        return ['mail'];
    }
    
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Nouveau mot de passe chauffeur - ' . config('app.name'))
            ->greeting('Bonjour ' . $notifiable->full_name)
            ->line("Un nouveau chauffeur a été créé : {$this->driverFullName}")
            ->line("Voici son mot de passe : {$this->password}")
            ->line("Merci de lui communiquer ces informations de manière sécurisée.")
            ->salutation('Cordialement,');
    }
}
