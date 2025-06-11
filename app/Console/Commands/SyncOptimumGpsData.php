<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\CompanyAccount;
use App\Models\CompanyAccountSettings;
use App\Models\GpsProviderCompany;
use App\Models\Vehicle;
use App\Models\VehicleGpsData;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Arr;

class SyncOptimumGpsData extends Command
{
    protected $signature = 'sync:optimum-gps';
    protected $description = 'Sync GPS data from Optimum for all companies using direct API calls.';

    public function handle()
    {
        $this->info('Starting Optimum GPS data sync...');

        $gpsVendor = GpsProviderCompany::where('name', 'optimum')->first();
        if (!$gpsVendor) {
            $this->error('Optimum GPS vendor not found. Please ensure it is configured in the gps_provider_companies table.');
            Log::error('Optimum GPS Sync: Optimum GPS vendor not found.');
            return 1;
        }

        $allCompanies = CompanyAccount::all();

        foreach ($allCompanies as $company) {
            $this->info("Processing company: {$company->name} (ID: {$company->id})");

            $vehiclesInDbLog = collect();
            $vehiclesNotInDbLog = collect();

            $companySettingsModel = CompanyAccountSettings::where('company_account_id', $company->id)->first();
            if (!$companySettingsModel) {
                $this->warn("Company settings not found for company ID: {$company->id}. Skipping.");
                Log::warning('Optimum GPS Sync: Company settings not found', ['company_id' => $company->id]);
                continue;
            }

            $companySettings = $companySettingsModel->settings;
            $optimumParams = Arr::get($companySettings, 'optimum_params', []);
            $clientId = $optimumParams['client_id'] ?? null;
            $clientSecret = $optimumParams['client_secret'] ?? null;

            if (!$clientId || !$clientSecret) {
                $this->warn("Optimum API credentials (client_id or client_secret) not found in settings for company ID: {$company->id}. Skipping.");
                Log::warning('Optimum GPS Sync: API credentials not found', ['company_id' => $company->id]);
                continue;
            }

            // 1. Get Access Token
            $tokenUrl = config('services.optimum.token_url');
            if (!$tokenUrl) {
                $this->error("Optimum token URL not configured in services.php. Skipping company ID: {$company->id}.");
                Log::error('Optimum GPS Sync: Token URL not configured.', ['company_id' => $company->id]);
                continue;
            }

            $tokenResponse = Http::asForm()->withBasicAuth($clientId, $clientSecret)->post($tokenUrl, [
                'grant_type' => 'client_credentials',
            ]);

            if (!$tokenResponse->successful()) {
                $this->error("Failed to retrieve Optimum access token for company ID: {$company->id}. Status: " . $tokenResponse->status());
                Log::error('Optimum GPS Sync: Failed to retrieve access token', [
                    'company_id' => $company->id,
                    'status' => $tokenResponse->status(),
                    'response' => $tokenResponse->body(),
                ]);
                continue;
            }
            $accessToken = $tokenResponse->json('access_token');
            if (!$accessToken) {
                $this->error("Optimum access token not found in response for company ID: {$company->id}.");
                Log::error('Optimum GPS Sync: Access token not in response', ['company_id' => $company->id, 'response' => $tokenResponse->json()]);
                continue;
            }
            $this->info("Access token retrieved for company ID: {$company->id}");

            // 2. Fetch GPS Data
            $apiUrl = config('services.optimum.api_url');
            if (!$apiUrl) {
                $this->error("Optimum API URL not configured in services.php. Skipping company ID: {$company->id}.");
                Log::error('Optimum GPS Sync: API URL not configured.', ['company_id' => $company->id]);
                continue;
            }
            $dataUrl = rtrim($apiUrl, '/') . '/Geolocation/Vehicles';
            $gpsDataResponse = Http::withToken($accessToken)->get($dataUrl);

            if (!$gpsDataResponse->successful()) {
                $this->error("Error fetching GPS data from Optimum for company ID: {$company->id}. Status: " . $gpsDataResponse->status());
                Log::error('Optimum GPS Sync: Error fetching GPS data', [
                    'company_id' => $company->id,
                    'status' => $gpsDataResponse->status(),
                    'response' => $gpsDataResponse->body(),
                ]);
                continue;
            }

            $optimumVehicleDataList = $gpsDataResponse->json();
            if (!is_array($optimumVehicleDataList)) {
                $this->error("Optimum GPS data is not in the expected format (array) for company ID: {$company->id}.");
                Log::error('Optimum GPS Sync: GPS data not an array', ['company_id' => $company->id, 'response' => $optimumVehicleDataList]);
                continue;
            }
            $this->info("Fetched " . count($optimumVehicleDataList) . " vehicle records from Optimum for company ID: {$company->id}");

            // 3. Process and Save Data
            $companyVehicles = Vehicle::where('company_account_id', $company->id)
                ->where('gps_vendor', $gpsVendor->id)
                ->get();

            foreach ($optimumVehicleDataList as $optimumVehicleData) {
                $isFound = false;
                $apiPlateNumber = Str::upper(str_replace(' ', '', $optimumVehicleData['registrationNumber'] ?? ''));

                if (empty($apiPlateNumber)) {
                    Log::debug('Optimum GPS Sync: Empty registration number from API', ['company_id' => $company->id, 'data' => $optimumVehicleData]);
                    continue;
                }

                foreach ($companyVehicles as $vehicle) {
                    $dbPlateNumber = Str::upper(str_replace(' ', '', $vehicle->plate_number));
                    $dbTempPlateNumber = Str::upper(str_replace(' ', '', $vehicle->temporary_plate_number ?? ''));

                    if ($apiPlateNumber === $dbPlateNumber || (!empty($dbTempPlateNumber) && $apiPlateNumber === $dbTempPlateNumber)) {
                        $lastPosition = $optimumVehicleData['lastPosition'] ?? [];
                        $speed = $lastPosition['speed'] ?? 0;
                        $status = $speed > 5 ? 'Moving' : 'Parked'; // km/h

                        VehicleGpsData::create([
                            'gps_time' => isset($lastPosition['date']) ? Carbon::parse($lastPosition['date'])->setTimezone('UTC') : null,
                            'odometer' => $optimumVehicleData['mileageKm'] ?? null,
                            'ign_status' => $status, // Simplified, same as status
                            'speed' => $speed,
                            'latitude' => $lastPosition['latitude'] ?? null,
                            'longitude' => $lastPosition['longitude'] ?? null,
                            'status' => $status,
                            'vendor' => $gpsVendor->id,
                            'poi' => '', // Not available from Optimum
                            'ac_status' => 'Active', // Default as we are receiving data
                            'company' => $vehicle->company_account_id,
                            'vehicle' => $vehicle->id,
                            'angle' => 0, // Not available
                            'fuel_level' => 0, // Not available
                            'battery_percentage' => 0, // Not available
                            // created_at and updated_at will be handled by Eloquent timestamps
                        ]);
                        $vehiclesInDbLog->push($apiPlateNumber);
                        $isFound = true;
                        break; 
                    }
                }
                if (!$isFound) {
                    $vehiclesNotInDbLog->push($apiPlateNumber);
                }
            }
            Log::info('Optimum GPS Sync Results', [
                'company_id' => $company->id,
                'company_name' => $company->name,
                'provider' => $gpsVendor->name,
                'vehicles_synced_found_in_db' => $vehiclesInDbLog->unique()->values()->toArray(),
                'vehicles_from_api_not_found_in_db' => $vehiclesNotInDbLog->unique()->values()->toArray(),
            ]);
            $this->info("Finished processing for company ID: {$company->id}. Synced: " . $vehiclesInDbLog->count() . ". Not found in DB: " . $vehiclesNotInDbLog->count());

        }
        $this->info('Optimum GPS data sync completed.');
        return 0;
    }
}
