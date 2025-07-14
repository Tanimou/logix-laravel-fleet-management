<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\CompanyAccount;
use App\Models\CompanyAccountSettings;
use App\Models\GpsProviderCompany;
use App\Models\Vehicle;
use App\Models\VehicleGpsData;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use JsonException; // Added import for global JsonException

class SyncOkontrolGpsData extends Command
{
    protected $signature = 'sync:okontrol-gps';
    protected $description = 'Sync GPS data from Okontrol for all companies';

    public function handle()
    {
        $this->info('Starting Okontrol GPS data sync...');
        $allCompanies = CompanyAccount::all();
        $vendor = GpsProviderCompany::where('name', 'okontrol')->first();
        if (!$vendor) {
            $this->error('Okontrol GPS vendor not found.');
            return 1;
        }
        foreach ($allCompanies as $company) {
            $vehicleInDb = collect();
            $vehicleNotInDb = collect();
            $companySettingsModel = CompanyAccountSettings::where('company_account_id', $company->id)->first();
            if (!$companySettingsModel) {
                Log::debug('Company settings not found', ['company' => $company->id]);
                continue;
            }
            $companySettings = $companySettingsModel->settings;
            $okontrolParams = Arr::get($companySettings, 'okontrol_params', []);
            if (!isset($okontrolParams['user'], $okontrolParams['password'])) {
                Log::debug('okontrol_params not found in company settings', ['company' => $company->id]);
                continue;
            }
            $params = [
                'token' => 'getLiveData',
                'user' => $okontrolParams['user'],
                'pass' => $okontrolParams['password'],
                'format' => 'json',
            ];
            $url = config('services.okontrol.api_url');
            $response = Http::get($url, $params);
            if (!$response->ok()) {
                Log::error('Error fetching data from Okontrol', ['company' => $company->id, 'status' => $response->status()]);
                continue;
            }
            $raw = $response->body();

            /* Strip UTF-8 BOM if present */
            $raw = ltrim($raw, "\xEF\xBB\xBF");     // 0xEFBBBF = UTF-8 BOM bytes

            /* Ensure UTF-8 encoding (just in case) */
            $raw = mb_convert_encoding($raw, 'UTF-8', 'UTF-8');

            /* Decode with exceptions so failures are obvious */
            try {
                $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                Log::error('Failed to decode JSON', ['error' => $e->getMessage()]);
                
                throw $e;      // or handle it as you like
            }            //$data = json_decode($response->body());
            if (!isset($data['root']['VehicleData'])) continue;
            $vehicles = Vehicle::where('company_account_id', $company->id)
                ->where('gps_vendor', $vendor->id)
                ->get();
            $vehiclePlateNumbersDb = collect($vehicles)->mapWithKeys(function($vehicle) {
                return [$this->normalizeString($vehicle->plate_number) => $vehicle];
            });
            $vehicleTempPlateNumbersDb = collect($vehicles)->mapWithKeys(function($vehicle) {
                return [$this->normalizeString($vehicle->temporary_plate_number) => $vehicle];
            });
            foreach ($data['root']['VehicleData'] as $vehicleGpsData) {
                $vehicleName = $this->normalizeString($vehicleGpsData['Vehicle_Name']);
                $vehicleNo = $this->normalizeString($vehicleGpsData['Vehicle_No']);
                $vehicle = $vehiclePlateNumbersDb->get($vehicleName)
                    ?: $vehicleTempPlateNumbersDb->get($vehicleName)
                    ?: $vehiclePlateNumbersDb->get($vehicleNo)
                    ?: $vehicleTempPlateNumbersDb->get($vehicleNo);
                if ($vehicle) {
                    $vehicleInDb->push($vehicleName);
                    $gpsData = new VehicleGpsData([
                        'gps_time' => $vehicleGpsData['GPSActualTime'] ?? null,
                        'location' => $vehicleGpsData['Location'] ?? null,
                        'odometer' => isset($vehicleGpsData['Odometer']) ? (int)$vehicleGpsData['Odometer'] : null,
                        'ign_status' => $vehicleGpsData['IGN'] ?? null,
                        'speed' => isset($vehicleGpsData['Speed']) ? (int)$vehicleGpsData['Speed'] : null,
                        'latitude' => isset($vehicleGpsData['Latitude']) ? (float)$vehicleGpsData['Latitude'] : null,
                        'longitude' => isset($vehicleGpsData['Longitude']) ? (float)$vehicleGpsData['Longitude'] : null,
                        'status' => $vehicleGpsData['Status'] ?? null,
                        'vendor' => $vendor->id,
                        'poi' => $vehicleGpsData['POI'] ?? null,
                        'ac_status' => $vehicleGpsData['AC'] ?? null,
                        'company' => $vehicle->company_account_id,
                        'vehicle' => $vehicle->id,
                        'angle' => isset($vehicleGpsData['Angle']) ? (float)$vehicleGpsData['Angle'] : null,
                        'battery_percentage' => isset($vehicleGpsData['battery_percentage']) ? (int)$vehicleGpsData['battery_percentage'] : null,
                        'created_at' => Carbon::now(),
                        'updated_at' => Carbon::now(),
                    ]);
                    $gpsData->save();
                } else {
                    $vehicleNotInDb->push($vehicleName);
                }
            }
            Log::debug('Okontrol GPS sync results', [
                'company' => $company->id,
                'provider' => $vendor->name,
                'vehicle_in_db' => $vehicleInDb->toArray(),
                'vehicle_not_in_db' => $vehicleNotInDb->toArray(),
            ]);
        }
        $this->info('Okontrol GPS data sync completed.');
        return 0;
    }
        protected function normalizeString($string)
    {
        $string = trim($string);
        $string = preg_replace('/\s+/', '', $string);
        $string = preg_replace('/[^\w]/', '', $string);
        return strtoupper($string);
    }

}
