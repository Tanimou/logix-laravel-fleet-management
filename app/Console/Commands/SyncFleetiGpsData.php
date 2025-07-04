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
use Illuminate\Support\Str;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

class SyncFleetiGpsData extends Command
{
    protected $signature = 'sync:fleeti-gps';
    protected $description = 'Sync GPS data from Fleeti for all companies';

    public function handle()
    {
        $this->info('Starting Fleeti GPS data sync...');
        $allCompanies = CompanyAccount::all();
        $gpsVendor = GpsProviderCompany::where('name', 'fleeti')->first();
        if (!$gpsVendor) {
            $this->error('Fleeti GPS vendor not found.');
            return 1;
        }
        foreach ($allCompanies as $company) {
            $vehicleInDb = collect();
            $vehiclesHaveNoGpsData = collect();
            $vehicleNotInDb = collect();
            $companySettingsModel = CompanyAccountSettings::where('company_account_id', $company->id)->first();
            if (!$companySettingsModel) {
                Log::debug('Company settings not found', ['company' => $company->id]);
                continue;
            }
            $companySettings = $companySettingsModel->settings;
            $fleetiParams = Arr::get($companySettings, 'fleeti_params', []);
            if (!isset($fleetiParams['x-api-key'])) {
                Log::debug('fleeti_params not found in company settings', ['company' => $company->id]);
                continue;
            }
            $apiKey = $fleetiParams['x-api-key'];
            $url = config('services.fleeti.track_url');
            $response = Http::withHeaders(['x-api-key' => $apiKey])->get($url);
            if (!$response->ok()) {
                Log::error('Error fetching data from Fleeti', ['company' => $company->id, 'status' => $response->status()]);
                continue;
            }
            $data = $response->json();
            if (!isset($data['results'])) continue;
            foreach ($data['results'] as $vehicleGpsData) {
                $isFound = false;
                $plateFleeti = $this->normalizeString($vehicleGpsData['properties']['licensePlate']);
                $tempPlateFleeti = $this->normalizeString($vehicleGpsData['properties']['licensePlateUnformatted']);
                $vehicles = Vehicle::where('company_account_id', $company->id)
                    ->where('gps_vendor', $gpsVendor->id)
                    ->get();
                foreach ($vehicles as $vehicle) {
                    $plate = $this->normalizeString($vehicle->plate_number);
                    $tempPlate = $this->normalizeString($vehicle->temporary_plate_number);
                    if (in_array($plateFleeti, [$plate, $tempPlate]) || in_array($tempPlateFleeti, [$plate, $tempPlate])) {
                        if (!empty($vehicleGpsData['gateways'])) {
                            $gateway = $vehicleGpsData['gateways'][0];
                            $battery = isset($gateway['state']['battery']['level']) ? $gateway['state']['battery']['level'] : 0;
                            $movementStatus = $gateway['state']['movementStatus'] ?? null;
                            $status = $movementStatus === 10 ? 'Parked' : ($movementStatus === 20 ? 'Moving' : 'Stopped');
                            $connectionStatus = $gateway['state']['connectionStatus'] ?? null;
                            $acStatus = match($connectionStatus) {
                                10 => 'Signal Lost',
                                20 => 'Just registered',
                                22 => 'Just replaced',
                                30 => 'Offline',
                                40 => 'Idle',
                                default => 'Active',
                            };
                            $position = $gateway['state']['position'] ?? [];
                            $gpsData = new VehicleGpsData([
                                'gps_time' => $position['updatedAt'] ?? null,
                                'odometer' => (int) $gateway['counters'][1]['value'] ?? null,
                                'ign_status' => $status,
                                'speed' => $position['speed'] ?? null,
                                'latitude' => $position['location']['latitude'] ?? null,
                                'longitude' => $position['location']['longitude'] ?? null,
                                'status' => $status,
                                'vendor' => $gpsVendor->id,
                                'poi' => '',
                                'ac_status' => $acStatus,
                                'company' => $vehicle->company_account_id,
                                'vehicle' => $vehicle->id,
                                'angle' => 0,
                                'fuel_level' => 0,
                                'battery_percentage' => (float)$battery,
                                'created_at' => Carbon::now(),
                                'updated_at' => Carbon::now(),
                            ]);
                            $gpsData->save();
                            $vehicleInDb->push($plate);
                            $isFound = true;
                        } else {
                            $vehiclesHaveNoGpsData->push($vehicleGpsData['properties']['licensePlate']);
                        }
                    }
                }
                if (!$isFound) {
                    $vehicleNotInDb->push($vehicleGpsData['properties']['licensePlate']);
                }
            }
            Log::debug('Fleeti GPS sync results', [
                'company' => $company->id,
                'provider' => $gpsVendor->name,
                'vehicle_in_db' => $vehicleInDb->toArray(),
                'vehicle_not_in_db' => $vehicleNotInDb->toArray(),
                'vehicles_have_no_gps_data' => $vehiclesHaveNoGpsData->toArray(),
            ]);
        }
        $this->info('Fleeti GPS data sync completed.');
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
