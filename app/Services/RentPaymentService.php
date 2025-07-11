<?php

namespace App\Services;

use App\Models\LeasingContract;
use App\Models\RentPayment;
use App\Enums\LocationTypeEnum;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RentPaymentService
{
    /**
     * Generate rent payment schedule for a leasing contract.
     *
     * @param LeasingContract $contract
     * @param int $monthsToGenerate Number of months to generate from current date
     * @return array Array of created rent payment IDs
     */
    public function generatePaymentSchedule(LeasingContract $contract, int $monthsToGenerate = 1)
    {
        $createdPaymentIds = [];
        
        $startDate = Carbon::parse($contract->start_date);
        $endDate = Carbon::parse($contract->end_date);
        $periodicity = $contract->periodicity;
        
        // Calculate the end date for generation based on months parameter
        $generationEndDate = Carbon::now()->addMonths($monthsToGenerate)->endOfMonth();
        
        // Use the earlier of contract end date or generation end date
        $actualEndDate = $endDate->lt($generationEndDate) ? $endDate : $generationEndDate;
        
        // Determine the payment amount based on contract type
        $paymentAmount = $this->calculatePaymentAmount($contract);
        Log::info("Calculating payment amount for contract #{$contract->id}: {$paymentAmount}");
        
        // Generate payment dates based on periodicity for the specified period
        $paymentDates = $this->generatePaymentDates($startDate, $actualEndDate, $periodicity, $monthsToGenerate);
        $datesStr = array_map(fn($date) => $date->toDateString(), $paymentDates);
        Log::info("Generated payment dates for contract #{$contract->id}: " . implode(', ', $datesStr));
        
        // Create rent payment records
        foreach ($paymentDates as $date) {
            // Check if payment for this date already exists
            $existingPayment = RentPayment::where('leasing_contract_id', $contract->id)
                ->where('due_date', $date->toDateString())
                ->first();
                
            if ($existingPayment) {
                Log::info("Payment already exists for contract #{$contract->id} due on {$date->toDateString()}");
                continue;
            }
            
            Log::info("Creating payment for contract #{$contract->id} due on {$date->toDateString()} with amount {$paymentAmount}");
            $payment = RentPayment::create([
                'leasing_contract_id' => $contract->id,
                'due_date' => $date,
                'amount_due' => $paymentAmount,
                'status' => 'unpaid',
            ]);
            
            $createdPaymentIds[] = $payment->id;
            Log::info("Created payment #{$payment->id} for contract #{$contract->id} due on {$date->toDateString()} with amount {$paymentAmount}");
        }
        
        return $createdPaymentIds;
    }
    
    /**
     * Calculate payment amount based on contract type.
     *
     * @param LeasingContract $contract
     * @return float
     */
    private function calculatePaymentAmount(LeasingContract $contract)
    {
        switch ($contract->location_type) {
            case LocationTypeEnum::FIXED:
                return $contract->fixed_rent_amount;
                
            case LocationTypeEnum::VARIABLE_USAGE:
                // For variable usage, we use the base rent as the default due amount
                return $contract->base_rent_amount;
                
            case LocationTypeEnum::VARIABLE_REVENUE:
                // For revenue-based, we use the minimum guaranteed amount
                return $contract->minimum_guaranteed_rent;
                
            case LocationTypeEnum::FINANCIAL_ADVANCE:
                // Calculate monthly payment based on financing terms
                $principal = $contract->financed_amount;
                $months = $contract->months_count;
                $rate = $contract->annual_interest_rate / 100 / 12; // Monthly interest rate
                
                // Calculate payment using amortization formula (P = Pv * r * (1 + r)^n / ((1 + r)^n - 1))
                if ($rate > 0) {
                    return $principal * $rate * pow(1 + $rate, $months) / (pow(1 + $rate, $months) - 1);
                } else {
                    return $principal / $months;
                }
                
            default:
                return $contract->fixed_rent_amount;
        }
    }
    
    /**
     * Generate payment dates based on contract periodicity.
     *
     * @param Carbon $startDate
     * @param Carbon $endDate
     * @param string $periodicity
     * @param int $monthsToGenerate
     * @return array
     */
    private function generatePaymentDates(Carbon $startDate, Carbon $endDate, string $periodicity, int $monthsToGenerate = 1)
    {
        $dates = [];
        $currentDate = Carbon::now()->startOfMonth(); // Start from current month
        $maxDate = Carbon::now()->addMonths($monthsToGenerate)->endOfMonth();
        
        // Ensure we don't go beyond contract dates
        $actualStartDate = $startDate;
        $actualEndDate = $endDate->lt($maxDate) ? $endDate : $maxDate;
        
        $currentDate = $actualStartDate->copy();
        
        while ($currentDate->lte($actualEndDate)) {
            
            
            // Move to the next period
            switch ($periodicity) {
                case 'daily':
                    $currentDate->addDay();
                    $dates[] = $currentDate->copy();
                    break;
                case 'monthly':
                    $currentDate->addMonth();
                    $dates[] = $currentDate->copy();
                    break;
                case 'annually':
                    $currentDate->addYear();
                    $dates[] = $currentDate->copy();
                    break;
                default:
                    $currentDate->addMonth(); // Default to monthly
                    break;
            }
        }
        
        return $dates;
    }
}
