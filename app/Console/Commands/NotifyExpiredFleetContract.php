<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\CompanyAccount;
use App\Models\Notification;
use App\Models\VehicleContract;
use App\Models\User;
use App\Models\Fleet;
use App\Services\NotificationService;
use Carbon\Carbon;

class NotifyExpiredFleetContract extends Command
{
    protected $signature = 'fleet:check-expired-contracts';
    protected $description = 'Check and notify about expired fleet contracts';

    public function handle()
    {
        $now = Carbon::now();
        $this->info("Checking expired fleet contracts...");

        // Get all company accounts
        $companies = CompanyAccount::all();
        foreach ($companies as $company) {
            // Get admin users for this company
            $adminUsers = User::where('is_super_user', true)
                            ->where('company_account_id', $company->id)
                            ->get();

            // Get all fleets for this company
            $fleets = Fleet::where('company_account_id', $company->id)->get();

            foreach ($fleets as $fleet) {
                // Get the contract for this fleet
                $contract = VehicleContract::find($fleet->vehicle_contract_id);
                if (!$contract) continue;

                if ($contract->contract_end_date < $now) {
                    // Update contract status
                    $contract->status = "Expiré";
                    $contract->save();

                    $title = "Contrat de flotte expiré";
                    $message = "Le contrat de flotte '{$contract->title}' est expiré.";

                    // Check if notification already exists
                    if (!Notification::where('body', $message)
                                  ->where('company_account_id', $company->id)
                                  ->where('recipient_id', $contract->id)
                                  ->exists()) {
                        // Notify admin users
                        foreach ($adminUsers as $admin) {
                            NotificationService::sendNotification(
                                $admin->id,
                                $title,
                                $message,
                                $company->id,
                                $contract->id,
                                'fleet_contract',
                                'alert'
                            );
                        }
                        
                        $this->info("Sent expiration notification for contract: {$contract->title}");
                    }
                }
            }
        }

        $this->info("Completed checking expired fleet contracts.");
    }
}
