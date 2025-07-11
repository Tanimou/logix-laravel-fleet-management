<?php

namespace App\Notifications;

use App\Models\RentPayment;
use App\Services\Firebase\FirebaseMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

class RentPaymentDueNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $timeout = 30;

    /**
     * @var RentPayment
     */
    protected $payment;

    /**
     * Create a new notification instance.
     */
    public function __construct(RentPayment $payment)
    {
        $this->payment = $payment;
        $this->queue = 'emails';
        $this->connection = 'database';

    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $dueDate = Carbon::parse($this->payment->due_date)->format('d/m/Y');
        $contract = $this->payment->leasingContract;
        $amountDue = number_format($this->payment->amount_due, 2);
        
        return (new MailMessage)
            ->subject('Rappel de paiement de loyer à venir')
            ->greeting('Bonjour,')
            ->line("Nous vous rappelons qu'un paiement de loyer est prévu pour le contrat \"{$contract->title}\".")
            ->line("Date d'échéance: {$dueDate}")
            ->line("Montant dû: {$amountDue} FCFA")
            ->action('Voir les détails', url('/user/rent-payments/' . $this->payment->id))
            ->line('Merci de votre attention.');
    }


}
