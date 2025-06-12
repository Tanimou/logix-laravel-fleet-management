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

class SyncTracksafeGpsData extends Command
{
    protected $signature = 'sync:tracksafe-gps';
    protected $description = 'Sync GPS data from Tracksafe for all companies using direct API calls.';

    /**
     * @var int|null
     */
    protected $lastQueryPositionTime = null;

    public function handle()
    {
        $this->info('Starting Tracksafe GPS data sync...');

        $gpsVendor = GpsProviderCompany::where('name', 'tracksafe')->first();
        if (!$gpsVendor) {
            $this->error('Tracksafe GPS vendor not found. Please ensure it is configured in the gps_provider_companies table.');
            Log::error('Tracksafe GPS Sync: Tracksafe GPS vendor not found.');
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
                Log::warning('Tracksafe GPS Sync: Company settings not found', ['company_id' => $company->id]);
                continue;
            }

            $companySettings = $companySettingsModel->settings;
            $tracksafeParams = Arr::get($companySettings, 'tracksafe_params', []);
            $username = $tracksafeParams['tracksafe_username'] ?? null;
            $password = $tracksafeParams['tracksafe_password'] ?? null;

            if (!$username || !$password) {
                $this->warn("Tracksafe API credentials (username or password) not found in settings for company ID: {$company->id}. Skipping.");
                Log::warning('Tracksafe GPS Sync: API credentials not found', ['company_id' => $company->id]);
                continue;
            }

            // 1. Get Authentication Token
            $token = $this->getTracksafeToken($username, $password);
            if (!$token) {
                $this->error("Failed to retrieve Tracksafe authentication token for company ID: {$company->id}.");
                continue;
            }
            $this->info("Authentication token retrieved for company ID: {$company->id}");

            // 2. Fetch Device List
            $devices = $this->getTracksafeDevices($username, $password);
            if (!$devices || empty($devices)) {
                $this->error("No devices found for company ID: {$company->id}.");
                Log::error('Tracksafe GPS Sync: No devices found', ['company_id' => $company->id]);
                continue;
            }
            $this->info("Fetched " . count($devices) . " devices from Tracksafe for company ID: {$company->id}");

            // 3. Fetch Position Data
            $positionData = $this->getTracksafePosition($username, $password);
            if (!$positionData || !isset($positionData['records']) || !is_array($positionData['records'])) {
                $this->error("No position data found for company ID: {$company->id}.");
                Log::error('Tracksafe GPS Sync: No position data found', ['company_id' => $company->id]);
                continue;
            }
            $this->info("Fetched position data for " . count($positionData['records']) . " records for company ID: {$company->id}");

            // 4. Process and Save Data
            $companyVehicles = Vehicle::where('company_account_id', $company->id)
                ->where('gps_vendor', $gpsVendor->id)
                ->get();

            foreach ($devices as $device) {
                $isFound = false;
                $deviceId = $device['deviceid'] ?? '';
                $deviceName = $device['devicename'] ?? '';
                
                if (empty($deviceName)) {
                    Log::debug('Tracksafe GPS Sync: Empty device name from API', ['company_id' => $company->id, 'device_id' => $deviceId]);
                    continue;
                }

                $normalizedDeviceName = $this->normalizeString($deviceName);

                // Find the device's position data record
                $vehicleGpsData = null;
                foreach ($positionData['records'] as $record) {
                    if (($record['deviceid'] ?? '') === $deviceId) {
                        $vehicleGpsData = $record;
                        break;
                    }
                }

                if (!$vehicleGpsData) {
                    Log::debug('Tracksafe GPS Sync: No position data found for device', ['company_id' => $company->id, 'device_id' => $deviceId, 'device_name' => $deviceName]);
                    continue;
                }

                foreach ($companyVehicles as $vehicle) {
                    $dbPlateNumber = $this->normalizeString($vehicle->plate_number);
                    $dbTempPlateNumber = $this->normalizeString($vehicle->temporary_plate_number ?? '');

                    if ($normalizedDeviceName === $dbPlateNumber || (!empty($dbTempPlateNumber) && $normalizedDeviceName === $dbTempPlateNumber)) {
                        // Convert milliseconds to UTC Carbon instance
                        $gpsTime = isset($vehicleGpsData['devicetime']) ? Carbon::createFromTimestampMs($vehicleGpsData['devicetime'])->setTimezone('UTC') : null;
                        
                        // Determine status based on speed (similar to Python implementation)
                        $speed = $vehicleGpsData['speed'] ?? 0;
                        $status = $speed > 5 ? 'Moving' : 'Parked'; // km/h
                        
                        VehicleGpsData::create([
                            'gps_time' => $gpsTime,
                            'odometer' => $vehicleGpsData['totaldistance'] ?? null,
                            'ign_status' => $status, // Using speed-based status as ignition status
                            'speed' => $speed,
                            'latitude' => $vehicleGpsData['callat'] ?? null,
                            'longitude' => $vehicleGpsData['callon'] ?? null,
                            'status' => $status,
                            'vendor' => $gpsVendor->id,
                            'poi' => '', // Not available from Tracksafe
                            'ac_status' => 'Active', // Default as we are receiving data
                            'company' => $vehicle->company_account_id,
                            'vehicle' => $vehicle->id,
                            'angle' => $vehicleGpsData['course'] ?? 0,
                            'fuel_level' => $vehicleGpsData['totaloil'] ?? 0,
                            'battery_percentage' => $vehicleGpsData['voltagepercent'] ?? 0,
                            // created_at and updated_at will be handled by Eloquent timestamps
                        ]);
                        $vehiclesInDbLog->push($deviceName);
                        $isFound = true;
                        break;
                    }
                }
                
                if (!$isFound) {
                    $vehiclesNotInDbLog->push($deviceName);
                }   
            }

            Log::info('Tracksafe GPS Sync Results', [
                'company_id' => $company->id,
                'company_name' => $company->name,
                'provider' => $gpsVendor->name,
                'vehicles_synced_found_in_db' => $vehiclesInDbLog->unique()->values()->toArray(),
                'vehicles_from_api_not_found_in_db' => $vehiclesNotInDbLog->unique()->values()->toArray(),
            ]);
            $this->info("Finished processing for company ID: {$company->id}. Synced: " . $vehiclesInDbLog->count() . ". Not found in DB: " . $vehiclesNotInDbLog->count());
        }
        
        $this->info('Tracksafe GPS data sync completed.');
        return 0;
    }

    /**
     * Normalize a string by removing spaces, special characters and converting to uppercase
     *
     * @param string $string
     * @return string
     */
    protected function normalizeString($string)
    {
        $string = trim($string);
        $string = preg_replace('/\s+/', '', $string);
        $string = preg_replace('/[^\w]/', '', $string);
        return strtoupper($string);
    }

    /**
     * Get authentication token from Tracksafe API
     *
     * @param string $username
     * @param string $password
     * @return string|null
     */
    protected function getTracksafeToken($username, $password)
    {
        $baseUrl = config('services.tracksafe.api_url');
        $endpoint = "/webapi";
        
        try {
            $response = Http::withoutVerifying()->post($baseUrl . $endpoint . '?action=login&extend=self', [
                'type' => 'USER',
                'username' => $username,
                'password' => $password,
                'from' => 'web'
            ]);

            if (!$response->successful()) {
                Log::error('Tracksafe GPS Sync: Failed to retrieve token', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                return null;
            }

            $data = $response->json();
            if (!isset($data['token'])) {
                Log::error('Tracksafe GPS Sync: No token in response', ['response' => $data]);
                return null;
            }

            return $data['token'];
        } catch (\Exception $e) {
            Log::error('Tracksafe GPS Sync: Exception during token retrieval', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Get list of devices from Tracksafe API
     *
     * @param string $username
     * @param string $password
     * @return array|null
     */
    protected function getTracksafeDevices($username, $password)
    {
        $baseUrl = config('services.tracksafe.api_url');
        $endpoint = "/webapi";
        
        // First get the token
        $token = $this->getTracksafeToken($username, $password);
        if (!$token) {
            return null;
        }
        
        try {
            $response = Http::withoutVerifying()->post($baseUrl . $endpoint . '?action=querymonitorlist&extend=self&token=' . $token);

            if (!$response->successful()) {
                Log::error('Tracksafe GPS Sync: Failed to retrieve devices', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                return null;
            }

            $data = $response->json();

            if (!isset($data['groups']) || !is_array($data['groups'])) {
                Log::error('Tracksafe GPS Sync: No devices in response', ['response' => $data]);
                return null;
            }

            // Extract deviceid and devicename from each device
            $devices = [];
            foreach ($data['groups'] as $group) {
                foreach ($group['devices'] as $device){
                    $devices[] = [
                        'deviceid' => $device['deviceid'] ?? '',
                        'devicename' => $device['devicename'] ?? ''
                    ];
                }
            }
            
            return $devices;
        } catch (\Exception $e) {
            Log::error('Tracksafe GPS Sync: Exception during devices retrieval', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Get position data from Tracksafe API
     *
     * @param string $username
     * @param string $password
     * @param array $deviceIds
     * @return array|null
     */
    protected function getTracksafePosition($username, $password, $deviceIds = [])
    {
        $baseUrl = config('services.tracksafe.api_url');
        $endpoint = "/webapi";
        
        // First get the token
        $token = $this->getTracksafeToken($username, $password);
        if (!$token) {
            return null;
        }
        
        try {
            // Prepare request body with lastquerypositiontime
            $requestBody = [
                'deviceids' => $deviceIds,
                'lastquerypositiontime' => $this->lastQueryPositionTime ?? 0
            ];
            
            if ($this->lastQueryPositionTime === null) {
                Log::debug('Tracksafe GPS Sync: First request - using lastquerypositiontime = 0');
            }

            $response = Http::withoutVerifying()
                ->post($baseUrl . $endpoint . '?action=lastposition&extend=self&token=' . $token, $requestBody);

            if (!$response->successful()) {
                Log::error('Tracksafe GPS Sync: Failed to retrieve position data', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                return null;
            }

            $data = $response->json();
            
            // Update lastQueryPositionTime for next request
            if (isset($data['lastquerypositiontime'])) {
                $this->lastQueryPositionTime = intval($data['lastquerypositiontime']);
                Log::debug("Tracksafe GPS Sync: Updated lastquerypositiontime to: {$this->lastQueryPositionTime}");
            }
            
            return $data;
        } catch (\Exception $e) {
            Log::error('Tracksafe GPS Sync: Exception during position data retrieval', ['error' => $e->getMessage()]);
            return null;
        }
    }
}
