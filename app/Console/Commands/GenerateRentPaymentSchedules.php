<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\LeasingContract;
use App\Services\RentPaymentService;

class GenerateRentPaymentSchedules extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rent:generate-schedules {--months=1 : Number of months to generate from current date} {--force : Force regeneration of payment schedules even if they already exist}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate rent payment schedules for specified number of months';

    /**
     * Execute the console command.
     */
    public function handle(RentPaymentService $service)
    {
        $months = (int) $this->option('months');
        $force = $this->option('force');
        
        $this->info("Starting generation of rent payment schedules for {$months} month(s)...");
        
        $contracts = LeasingContract::all();
        $count = 0;
        $allCreatedPaymentIds = [];
        
        foreach ($contracts as $contract) {
            $this->line("Processing contract #{$contract->id} ({$contract->title})");
            
            // Generate payment schedule and get created payment IDs
            $createdPaymentIds = $service->generatePaymentSchedule($contract, $months);
            
            if (!empty($createdPaymentIds)) {
                $this->line("Generated " . count($createdPaymentIds) . " payment(s) for contract #{$contract->id}");
                $allCreatedPaymentIds = array_merge($allCreatedPaymentIds, $createdPaymentIds);
                $count++;
            } else {
                $this->line("No new payments generated for contract #{$contract->id} (may already exist)");
            }
        }
        
        $this->info("Done! Payment schedules generated for {$count} contracts with " . count($allCreatedPaymentIds) . " new payments.");
        
        // Send reminders for all newly created payments
        if (!empty($allCreatedPaymentIds)) {
            $this->info("Sending reminders for newly created payments...");
            
            foreach ($allCreatedPaymentIds as $paymentId) {
                $this->call('rent:send-reminders', ['--id' => $paymentId]);
            }
            
            $this->info("Reminders sent for all newly created payments!");
        }
        
        return Command::SUCCESS;
    }
}
