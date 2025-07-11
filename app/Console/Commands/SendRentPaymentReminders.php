<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\RentPayment;
use App\Notifications\RentPaymentDueNotification;
use App\Services\NotificationService;
use Carbon\Carbon;
use Filament\Notifications\Notification;

class SendRentPaymentReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rent:send-reminders {--id= : Specific rent payment ID to send reminder for}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send reminders for rent payments';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $paymentId = $this->option('id');
        
        if ($paymentId) {
            $this->info("Starting to send reminder for specific payment ID: {$paymentId}...");
        } else {
            $this->info("Starting to send reminders for all payments with no reminders sent...");
        }
        
        // Find payments based on ID filter or all payments with no reminders sent
        $query = RentPayment::where('status', '!=', 'paid')
            ->whereNull('reminder_sent_at')
            ->with(['leasingContract', 'leasingContract.vehicleOwner']);
            
        if ($paymentId) {
            $query->where('id', $paymentId);
        }
        
        $payments = $query->get();
        
        $this->info("Found {$payments->count()} payments that need reminders.");
        
        $totalNotificationsSent = 0;
        
        foreach ($payments as $payment) {
            $contract = $payment->leasingContract;
            $companyAccount = $contract->company->companyAccounts()->first();
            
            if (!$companyAccount) {
                $this->warn("No company account found for contract #{$contract->id}");
                continue;
            }
            
            // Get users who should receive the notification (super users + admin users with suivi_vehicles module)
            $users = $companyAccount->users()->with('profile')->get()->filter(function ($user) {
                // Add active user check
                if (!$user->is_active) {
                    return false;
                }
                // Include super users
                if ($user->is_super_user) {
                    return true;
                }
                
                // Include users with admin permission on suivi_vehicles module
                if ($user->profile && $user->profile->permissions) {
                    foreach ($user->profile->permissions as $permission) {
                        if (($permission['module_code'] ?? '') === 'suivi_vehicles' && 
                            ($permission['permission'] ?? '') === 'admin') {
                            return true;
                        }
                    }
                }
                
                return false;
            });
            
            $this->info("Sending reminders for payment #{$payment->id} (Contract: {$contract->title}) to " . $users->count() . " authorized users + vehicle owner.");
            
            // Prepare notification content
            $dueDate = Carbon::parse($payment->due_date)->format('d/m/Y');
            $amountDue = number_format($payment->amount_due, 2);
            $notificationTitle = 'Rappel de paiement de loyer';
            $notificationBody = "Contrat: {$contract->title} - Échéance: {$dueDate} - Montant: {$amountDue} FCFA";
            
            // Send notification to the vehicle owner as well
            $vehicleOwner = $contract->vehicleOwner;
            if ($vehicleOwner && $vehicleOwner->email) {
                // Send Laravel notification (email)
                $vehicleOwner->notify(new RentPaymentDueNotification($payment));
                
                // Send Firebase notification
                $firebaseResponse = NotificationService::sendNotification(
                    $vehicleOwner->id,
                    $notificationTitle,
                    $notificationBody,
                    $companyAccount->id,
                    $payment->id,
                    'rent_payment',
                    'reminder'
                );
                
                $this->line("Notification sent to vehicle owner: {$vehicleOwner->email}" . 
                    ($firebaseResponse ? " (Firebase: ✓)" : " (Firebase: ✗)"));
                $totalNotificationsSent++;
            } else {
                $this->warn("No vehicle owner or email found for contract #{$contract->id}");
            }

            if ($users->isEmpty()) {
                $this->warn("No authorized users found for company account #{$companyAccount->id} (super users or admin users with suivi_vehicles module)");
                continue;
            }
            
            // Send notifications to all users
            foreach ($users as $user) {
                // Send Laravel notification (email)
                $user->notify(new RentPaymentDueNotification($payment));
                
                // Send Firebase notification
                $firebaseResponse = NotificationService::sendNotification(
                    $user->id,
                    $notificationTitle,
                    $notificationBody,
                    $companyAccount->id,
                    $payment->id,
                    'rent_payment',
                    'reminder'
                );
                
                $userType = $user->is_super_user ? 'super user' : 'admin user (suivi_vehicles)';
                $this->line("Notification sent to {$user->email} ({$userType})" . 
                    ($firebaseResponse ? " (Firebase: ✓)" : " (Firebase: ✗)"));
                $totalNotificationsSent++;
            }

            // Mark as reminded
            $payment->reminder_sent_at = now();
            $payment->save();
            
            $this->line("Reminder sent for payment #{$payment->id} (Contract: {$contract->title})");
        }
        
        $this->info("Done sending reminders! Total notifications sent: {$totalNotificationsSent}");
        
        return Command::SUCCESS;
    }
}
