<?php

namespace App\Services;

use Propaganistas\LaravelPhone\PhoneNumber;

class PhoneNumberService
{
    /**
     * Verify and format a phone number
     * 
     * @param string $phoneNumber The phone number to verify
     * @param string $region The region code (default 'CI' for Côte d'Ivoire)
     * @return string|null Formatted phone number if valid, null if invalid
     */
    public function verifyAndFormatPhoneNumber(string $phoneNumber, string $region = 'CI'): ?string
    {
        try {
            $phone = new PhoneNumber($phoneNumber, $region);
            
            if ($phone->isValid()) {
                return $phone->formatInternational();
            }
            
            return null;
        } catch (\Exception $e) {
            return null;
        }
    }
}
