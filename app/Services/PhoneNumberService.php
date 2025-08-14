<?php

namespace App\Services;

// use Propaganistas\LaravelPhone\PhoneNumber;
use libphonenumber\PhoneNumberUtil;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;

class PhoneNumberService
// {
//     /**
//      * Verify and format a phone number
//      * 
//      * @param string $phoneNumber The phone number to verify
//      * @param string $region The region code (default 'CI' for Côte d'Ivoire)
//      * @return string|null Formatted phone number if valid, null if invalid
//      */
//     public function verifyAndFormatPhoneNumber(string $phoneNumber, string $region = 'CI'): ?string
//     {
//         try {
//             $phone = new PhoneNumber($phoneNumber, $region);
            
//             if ($phone->isValid()) {
//                 return $phone->formatInternational();
//             }
            
//             return null;
//         } catch (\Exception $e) {
//             return null;
//         }
//     }
// }
{
    /**
     * Vérifie et formate un numéro.
     *
     * @param  string|int  $phoneNumber
     * @param  string      $region       Code ISO 3166-1 alpha-2 (ex. CI)
     * @return string|null              Numéro formaté ou null si invalide
     */
    public static function verifyAndFormatPhoneNumber( $phoneNumber, string $region = 'CI'): ?string
    {
        if ($phoneNumber === '' || $phoneNumber === null) {
            return '';
        }

        $util = PhoneNumberUtil::getInstance();

        try {
            $parsed = $util->parse((string) $phoneNumber, $region);

            if (
                $util->isPossibleNumber($parsed) &&
                $util->isValidNumber($parsed) &&
                $util->getRegionCodeForNumber($parsed) === $region
            ) {
                return $util->format($parsed, PhoneNumberFormat::INTERNATIONAL);
            }

            return null;
        } catch (NumberParseException) {
            return null;
        }
    }
}
