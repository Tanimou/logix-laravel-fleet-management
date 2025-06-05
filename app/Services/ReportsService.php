<?php

namespace App\Services;

use App\Models\ClaimNotice;
use App\Models\Driver;
use App\Models\DriverPayment;
use App\Models\TripData;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportsService
{
    /**
     * Get total revenue for drivers in a specific date range and filters
     *
     * @param string $startDate Start date in Y-m-d format
     * @param string $endDate End date in Y-m-d format
     * @param string|null $driverId
     * @param string|null $vehicleId
     * @param string|null $companyAccountId
     * @return int
     */
    public static function getDriverTotalRevenue(
        string $startDate, 
        string $endDate, 
        ?string $driverId = null, 
        ?string $vehicleId = null,
        ?string $companyAccountId = null
    ): int {
        $query = DriverPayment::query();
        
        if ($companyAccountId) {
            $query->join('driver', 'driverpayment.driver_id', '=', 'driver.id')
                ->where('driver.company_account_id', $companyAccountId);
        }
        
        $query->whereBetween('driverpayment.payment_date', [
            Carbon::parse($startDate)->startOfDay(),
            Carbon::parse($endDate)->endOfDay(),
        ]);
            
        if ($driverId) {
            $query->where('driver_id', $driverId);
        }
        
        if ($vehicleId) {
            $query->where('vehicle_id', $vehicleId);
        }
        
        return $query->sum('pay_amount') ?? 0;
    }
    
    /**
     * Get total incidents for a specific date range and filters
     *
     * @param string $startDate Start date in Y-m-d format
     * @param string $endDate End date in Y-m-d format
     * @param string|null $driverId
     * @param string|null $vehicleId
     * @param string|null $companyAccountId
     * @return int
     */
    public static function getIncidentsCount(
        string $startDate, 
        string $endDate, 
        ?string $driverId = null, 
        ?string $vehicleId = null,
        ?string $companyAccountId = null
    ): int {
        $query = ClaimNotice::query();
        
        if ($companyAccountId) {
            $query->join('driver', 'claimnotice.driver_id', '=', 'driver.id')
                ->where('driver.company_account_id', $companyAccountId);
        }
        
        $query->whereBetween('claimnotice.claim_date', [
            Carbon::parse($startDate)->startOfDay(),
            Carbon::parse($endDate)->endOfDay(),
        ]);
            
        if ($driverId) {
            $query->where('driver_id', $driverId);
        }
        
        if ($vehicleId) {
            $query->where('vehicle_id', $vehicleId);
        }
        
        return $query->count();
    }
    
    /**
     * Get total trips count for a specific date range and filters
     *
     * @param string $startDate Start date in Y-m-d format
     * @param string $endDate End date in Y-m-d format
     * @param string|null $driverId
     * @param string|null $vehicleId
     * @param string|null $companyAccountId
     * @return int
     */
    public static function getTripsCount(
        string $startDate, 
        string $endDate, 
        ?string $driverId = null, 
        ?string $vehicleId = null,
        ?string $companyAccountId = null
    ): int {
        $query = TripData::query();
        
        if ($companyAccountId) {
            $query->join('vehicle', 'tripdata.vehicle', '=', 'vehicle.id')
                ->where('vehicle.company_account_id', $companyAccountId);
        }
        
        $query->whereBetween('tripdata.start_time', [
            Carbon::parse($startDate)->startOfDay(),
            Carbon::parse($endDate)->endOfDay(),
        ]);
            
        if ($vehicleId) {
            $query->where('vehicle', $vehicleId);
        }
        
        // If a driver is selected, we need to handle this differently
        // since TripData might not have a direct driver_id relation
        if ($driverId) {
            $driverVehicles = DB::table('driverassignment')
                ->where('driver_id', $driverId)
                ->pluck('vehicle_id')
                ->toArray();
                
            $query->whereIn('vehicle', $driverVehicles);
        }
        
        return $query->count();
    }
    
    /**
     * Get total distance for a specific date range and filters
     *
     * @param string $startDate Start date in Y-m-d format
     * @param string $endDate End date in Y-m-d format
     * @param string|null $driverId
     * @param string|null $vehicleId
     * @param string|null $companyAccountId
     * @return float
     */
    public static function getTotalDistance(
        string $startDate, 
        string $endDate, 
        ?string $driverId = null, 
        ?string $vehicleId = null,
        ?string $companyAccountId = null
    ): float {
        $query = TripData::query();
        
        if ($companyAccountId) {
            $query->join('vehicle', 'tripdata.vehicle', '=', 'vehicle.id')
                ->where('vehicle.company_account_id', $companyAccountId);
        }
        
        $query->whereBetween('tripdata.start_time', [
            Carbon::parse($startDate)->startOfDay(),
            Carbon::parse($endDate)->endOfDay(),
        ]);
            
        if ($vehicleId) {
            $query->where('vehicle', $vehicleId);
        }
        
        // If a driver is selected
        if ($driverId) {
            $driverVehicles = DB::table('driverassignment')
                ->where('driver_id', $driverId)
                ->pluck('vehicle_id')
                ->toArray();

            $query->whereIn('vehicle', $driverVehicles);
        }
        
        $totalDistance = $query->sum('distance') ?? 0;
        return round($totalDistance, 2);
    }
}
