<?php

namespace App\Services;

use App\Models\Vehicle;
use App\Models\LeasingContract;
use App\Models\TripData;
use App\Models\VehicleMaintenance;
use App\Models\CompanyAccountSettings;
use App\Models\VehicleGpsData;
use App\Models\ClaimNotice;
use App\Models\VehicleOwner;
use App\Models\RentPayment;
use App\Models\DriverPayment;
use App\Models\Driver;
use App\Models\CompanyAccount;
use App\Models\DriverAssignment;
use App\Enums\ContractTypeEnum;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class AdvancedReportsService
{
    /**
     * Get vehicles filtered by company account and vehicle category
     */
    private function getFilteredVehiclesQuery(string $companyAccountId): \Illuminate\Database\Eloquent\Builder
    {
        $companyAccount = CompanyAccount::find($companyAccountId);
        $vehicleCategory = $companyAccount && $companyAccount->company 
            ? $companyAccount->company->vehicle_category 
            : null;
        
        $query = Vehicle::where('company_account_id', $companyAccountId);
        
        if ($vehicleCategory) {
            $query->where('vehicle_category', $vehicleCategory?->value ?? $vehicleCategory);
        }
        return $query;
    }

    /**
     * Générer le rapport de performance de la flotte
     */
    public function getFleetPerformanceReport(string $companyAccountId, Carbon $startDate, Carbon $endDate, array $filters = []): array
    {
        // Retrieve company account and vehicle category first
        $companyAccount = CompanyAccount::find($companyAccountId);
        $vehicleCategory = $companyAccount ? $companyAccount->company->vehicle_category : null;
        $vehiclesQuery = Vehicle::where('company_account_id', $companyAccountId);
        if ($vehicleCategory) {
            $vehiclesQuery->where('vehicle_category', $vehicleCategory);
        }
        $vehicles = $vehiclesQuery->get();
        $totalVehicles = $vehicles->count();
        
        // Get page parameter from filters
        $page = isset($filters['page']) ? (int)$filters['page'] : 1;
        $perPage = isset($filters['per_page']) ? (int)$filters['per_page'] : 10;
        // Taux d'utilisation
        $activeVehicles = $this->getActiveVehiclesCount($companyAccountId, $startDate, $endDate);
        $utilizationRate = $totalVehicles > 0 ? ($activeVehicles / $totalVehicles) * 100 : 0;
        
        // Distance totale - Using VehicleGpsData and odometer difference
        $totalDistance = 0;
        foreach ($vehicles as $vehicle) {
            $gpsData = VehicleGpsData::where('vehicle', $vehicle->id)
                ->whereBetween('gps_time', [$startDate, $endDate])
                ->whereNotNull('odometer')
                ->orderBy('gps_time')
                ->get();
            
            if ($gpsData->count() > 1) {
                $firstReading = $gpsData->first()->odometer;
                $lastReading = $gpsData->last()->odometer;
                $distance = $lastReading - $firstReading;
                
                // Only add positive distance (in case of odometer reset)
                if ($distance > 0) {
                    $totalDistance += $distance;
                }
            }
        }
        
        // Revenu total brut
        $totalRevenue = DriverPayment::whereIn('vehicle_id', $vehicles->pluck('id'))
            ->whereBetween('payment_date', [$startDate, $endDate])
            ->sum('pay_amount') ?? 0;
        
        // Temps d'arrêt moyen
        $averageDowntime = $this->calculateAverageDowntime($companyAccountId, $startDate, $endDate);
        
        // Nombre de trajets/missions - Based on contract type
        $contractType = $companyAccount && $companyAccount->company ? $companyAccount->company->contract_type : null;
        if ($contractType === ContractTypeEnum::MANAGEMENT) {
            // For MANAGEMENT contracts, use TripData
            $totalTrips = TripData::whereIn('vehicle', $vehicles->pluck('id'))
                ->whereBetween('start_time', [$startDate, $endDate])
                ->count();
        } else {
            // For other contract types, use DriverAssignment
            $totalTrips = DriverAssignment::whereIn('vehicle_id', $vehicles->pluck('id'))
                ->where(function ($query) use ($startDate, $endDate) {
                    $query->whereBetween('assigned_from', [$startDate, $endDate])
                          ->orWhere(function ($q) use ($startDate, $endDate) {
                              $q->where('assigned_from', '<=', $endDate)
                                ->where('assigned_to', '>=', $startDate);
                          });
                })
                ->count();
        }
        
        // Generate utilization rate evolution data (10 points over time)
        $utilizationEvolution = $this->generateUtilizationEvolution($companyAccountId, $startDate, $endDate);
        
        // Get vehicle details with pagination
        $vehicleDetailsWithPagination = $this->getVehiclePerformanceDetails($companyAccountId, $startDate, $endDate, $page, $perPage);
        
        return [
            'utilization_rate' => round($utilizationRate, 2),
            'total_distance' => round($totalDistance, 2),
            'total_revenue' => round($totalRevenue, 2),
            'average_downtime' => round($averageDowntime, 2),
            'total_trips' => $totalTrips,
            'active_vehicles' => $activeVehicles,
            'total_vehicles' => $totalVehicles,
            'utilization_evolution' => $utilizationEvolution,
            'vehicle_details' => $vehicleDetailsWithPagination['data'],
            'pagination' => $vehicleDetailsWithPagination['pagination'],
            'period' => [
                'start' => $startDate->toDateString(),
                'end' => $endDate->toDateString()
            ]
        ];
    }

    /**
     * Générer le rapport de maintenance
     */
    public function getMaintenanceReport(string $companyAccountId, Carbon $startDate, Carbon $endDate, ?string $vehicleId = null): array
    {
        $query = VehicleMaintenance::whereHas('vehicle', function ($q) use ($companyAccountId) {
            $companyAccount = CompanyAccount::find($companyAccountId);
            $vehicleCategory = $companyAccount && $companyAccount->company 
                ? $companyAccount->company->vehicle_category 
                : null;
            
            $q->where('company_account_id', $companyAccountId);
            
            if ($vehicleCategory) {
                $q->where('vehicle_category', $vehicleCategory);
            }
        })->whereBetween('maintenance_start_date', [$startDate, $endDate]);
        
        if ($vehicleId) {
            $query->where('vehicle_id', $vehicleId);
        }
        
        $maintenances = $query->get();
        
        // Coût total de maintenance
        $totalCost = $maintenances->sum('maintenance_cost') ?? 0;
        
        // Temps d'immobilisation
        $totalDowntimeHours = $maintenances->sum(function ($maintenance) {
            if ($maintenance->maintenance_start_date && $maintenance->maintenance_end_date) {
                return Carbon::parse($maintenance->maintenance_start_date)
                    ->diffInHours(Carbon::parse($maintenance->maintenance_end_date));
            }
            return 0;
        });
        
        // Véhicules nécessitant une attention
        $vehiclesNeedingAttention = $this->getVehiclesNeedingAttention($companyAccountId);
        
        // Top 5 des interventions
        $topInterventions = $maintenances->groupBy('maintenance_type')
            ->map(function ($group) {
                return $group->count();
            })
            ->sortDesc()
            ->take(5);
        
        return [
            'total_cost' => round($totalCost, 2),
            'total_downtime_hours' => $totalDowntimeHours,
            'vehicles_needing_attention' => $vehiclesNeedingAttention,
            'top_interventions' => $topInterventions,
            'total_interventions' => $maintenances->count(),
            'average_cost_per_intervention' => $maintenances->count() > 0 ? round($totalCost / $maintenances->count(), 2) : 0,
            'maintenance_records' => $maintenances->load('vehicle') // Add the actual maintenance records with vehicle relation
        ];
    }

    /**
     * Générer le rapport de performance des conducteurs
     */
    public function getDriverPerformanceReport(string $companyAccountId, Carbon $startDate, Carbon $endDate, ?string $driverId = null): array
    {
        $driversQuery = DB::table('driver')
            ->where('company_account_id', $companyAccountId);
        
        if ($driverId) {
            $driversQuery->where('id', $driverId);
        }
        
        $drivers = $driversQuery->get();
        $driverPerformances = [];
        
        // Get company vehicle category for filtering vehicle-related data
        $companyAccount = CompanyAccount::find($companyAccountId);
        $vehicleCategory = $companyAccount && $companyAccount->company 
            ? $companyAccount->company->vehicle_category 
            : null;
        
        // Convert enum to string if it's an enum object
        $vehicleCategoryString = $vehicleCategory?->value ?? null;
        
        foreach ($drivers as $driver) {
            $driverPerformance = $this->calculateDriverPerformance($driver->id, $startDate, $endDate, $companyAccountId, $vehicleCategoryString);
            $driverPerformances[] = array_merge(['driver' => $driver], $driverPerformance);
        }
        
        // Trier par score de performance
        usort($driverPerformances, function ($a, $b) {
            return $b['performance_score'] <=> $a['performance_score'];
        });
        
        return [
            'drivers' => $driverPerformances,
            'average_performance_score' => collect($driverPerformances)->avg('performance_score'),
            'top_performers' => array_slice($driverPerformances, 0, 5),
            'bottom_performers' => array_slice(array_reverse($driverPerformances), 0, 5)
        ];
    }

    /**
     * Générer le rapport de consommation de carburant
     */
    public function getFuelConsumptionReport(string $companyAccountId, Carbon $startDate, Carbon $endDate, ?string $vehicleId = null): array
    {
        $vehicles = $this->getFilteredVehiclesQuery($companyAccountId);
        
        if ($vehicleId) {
            $vehicles->where('id', $vehicleId);
        }
        
        $vehicles = $vehicles->get();
        $fuelData = [];
        
        foreach ($vehicles as $vehicle) {
            $distance = $this->calculateVehicleDistanceFromGPS(
                $vehicle->id, 
                $startDate, 
                $endDate
            );
            
            // Simulation de consommation (à remplacer par de vraies données)
            $simulatedFuelLiters = $distance * 0.08; // 8L/100km
            $simulatedFuelCost = $simulatedFuelLiters * 650; // 650 FCFA/litre
            
            $fuelData[] = [
                'vehicle' => $vehicle,
                'distance' => $distance,
                'fuel_liters' => $simulatedFuelLiters,
                'fuel_cost' => $simulatedFuelCost,
                'consumption_per_100km' => $distance > 0 ? ($simulatedFuelLiters / $distance) * 100 : 0
            ];
        }
        
        $totalFuelCost = collect($fuelData)->sum('fuel_cost');
        $totalDistance = collect($fuelData)->sum('distance');
        $totalFuel = collect($fuelData)->sum('fuel_liters');
        $averageConsumption = $totalDistance > 0 ? 
            (collect($fuelData)->sum('fuel_liters') / $totalDistance) * 100 : 0;

        // Generate consumption by period data
        $consumptionByPeriod = $this->generateConsumptionByPeriod($fuelData, $startDate, $endDate);
        
        // Sort vehicles by consumption
        $sortedByConsumption = collect($fuelData)->sortByDesc('consumption_per_100km');
        $highestConsumers = $sortedByConsumption->take(5)->values()->toArray();
        $lowestConsumers = $sortedByConsumption->sortBy('consumption_per_100km')->take(5)->values()->toArray();
        
        // Group by vehicle category
        $consumptionByCategory = $this->generateConsumptionByCategory($fuelData);
        
        // Generate fuel alerts
        $fuelAlerts = $this->generateFuelAlerts($fuelData, $averageConsumption);
        
        // Calculate potential savings
        $potentialSavings = $this->calculatePotentialSavings($fuelData, $averageConsumption);
        
        return [
            'vehicles' => $fuelData,
            'total_fuel_cost' => round($totalFuelCost, 2),
            'total_consumption' => round($totalFuel, 2),
            'total_distance' => round($totalDistance, 2),
            'average_consumption' => round($averageConsumption, 2),
            'consumption_by_period' => $consumptionByPeriod,
            'highest_consumers' => $highestConsumers,
            'lowest_consumers' => $lowestConsumers,
            'consumption_by_category' => $consumptionByCategory,
            'fuel_alerts' => $fuelAlerts,
            'potential_savings' => $potentialSavings,
            'fuel_efficiency_anomalies' => $this->detectFuelAnomalies($fuelData)
        ];
    }

    /**
     * Générer le rapport d'incidents et sécurité
     */
    public function getIncidentsSecurityReport(string $companyAccountId, Carbon $startDate, Carbon $endDate, ?string $vehicleId = null): array
    {
        $query = ClaimNotice::whereHas('vehicle', function ($q) use ($companyAccountId) {
            $companyAccount = CompanyAccount::find($companyAccountId);
            $vehicleCategory = $companyAccount && $companyAccount->company 
                ? $companyAccount->company->vehicle_category 
                : null;
            
            $q->where('company_account_id', $companyAccountId);
            
            if ($vehicleCategory) {
                $q->where('vehicle_category', $vehicleCategory);
            }
        })->whereBetween('claim_date', [$startDate, $endDate]);
        
        if ($vehicleId) {
            $query->where('vehicle_id', $vehicleId);
        }
        
        $incidents = $query->with(['vehicle', 'driver'])->get();
        
        // Incidents ouverts vs résolus - using new status constants
        $openIncidents = $incidents->whereIn('status', [
            ClaimNotice::STATUS_OPEN, 
            ClaimNotice::STATUS_IN_PROGRESS
        ])->count();
        $resolvedIncidents = $incidents->whereIn('status', [
            ClaimNotice::STATUS_RESOLVED,
            ClaimNotice::STATUS_CLOSED
        ])->count();
        
        // Répartition par type d'incident - using incident_type field
        $incidentsByType = $incidents->groupBy(function ($incident) {
            return $incident->incident_type ? 
                (ClaimNotice::getIncidentTypes()[$incident->incident_type] ?? $incident->incident_type) : 
                'Non spécifié';
        })->map->count()->sortDesc();
        
        // Répartition par priorité
        $incidentsByPriority = $incidents->groupBy(function ($incident) {
            return ClaimNotice::getPriorityOptions()[$incident->priority] ?? $incident->priority;
        })->map->count();
        
        // Temps moyen de résolution - using resolved_at field
        $resolvedIncidentsWithDates = $incidents->filter(function ($incident) {
            return $incident->claim_date && $incident->resolved_at && 
                   in_array($incident->status, [ClaimNotice::STATUS_RESOLVED, ClaimNotice::STATUS_CLOSED]);
        });
        
        $averageResolutionTime = $resolvedIncidentsWithDates->isEmpty() ? 0 :
            $resolvedIncidentsWithDates->avg(function ($incident) {
                return Carbon::parse($incident->claim_date)->diffInDays($incident->resolved_at);
            });
        
        // Coûts des incidents
        $totalEstimatedCost = $incidents->sum('estimated_cost') ?? 0;
        $totalActualCost = $incidents->sum('actual_cost') ?? 0;
        $averageIncidentCost = $incidents->where('actual_cost', '>', 0)->avg('actual_cost') ?? 0;
        
        // Incidents par véhicule
        $incidentsByVehicle = $incidents->groupBy('vehicle.plate_number')->map(function ($vehicleIncidents) {
            return [
                'count' => $vehicleIncidents->count(),
                'resolved' => $vehicleIncidents->whereIn('status', [ClaimNotice::STATUS_RESOLVED, ClaimNotice::STATUS_CLOSED])->count(),
                'total_cost' => $vehicleIncidents->sum('actual_cost') ?? 0,
            ];
        })->sortByDesc('count');
        
        // Incidents par conducteur
        $incidentsByDriver = $incidents->filter(function ($incident) {
            return $incident->driver;
        })->groupBy('driver.full_name')->map(function ($driverIncidents) {
            return [
                'count' => $driverIncidents->count(),
                'resolved' => $driverIncidents->whereIn('status', [ClaimNotice::STATUS_RESOLVED, ClaimNotice::STATUS_CLOSED])->count(),
                'total_cost' => $driverIncidents->sum('actual_cost') ?? 0,
            ];
        })->sortByDesc('count');
        
        // Fréquence pour 10 000 km
        $totalDistance = TripData::whereHas('vehicle', function ($q) use ($companyAccountId) {
            $companyAccount = CompanyAccount::find($companyAccountId);
            $vehicleCategory = $companyAccount && $companyAccount->company 
                ? $companyAccount->company->vehicle_category 
                : null;
            
            $q->where('company_account_id', $companyAccountId);
            
            if ($vehicleCategory) {
                $q->where('vehicle_category', $vehicleCategory);
            }
        })->whereBetween('start_time', [$startDate, $endDate])->sum('distance') / 1000; // Convert to km
        
        $frequencyPer10000km = $totalDistance > 0 ? round(($incidents->count() / $totalDistance) * 10000, 2) : 0;
        
        // Incidents récents pour affichage
        $recentIncidents = $incidents->sortByDesc('claim_date')->take(10);
        
        // Tendances mensuelles
        $monthlyTrends = $incidents->groupBy(function ($incident) {
            return Carbon::parse($incident->claim_date)->format('Y-m');
        })->map(function ($monthIncidents) {
            return [
                'count' => $monthIncidents->count(),
                'resolved' => $monthIncidents->whereIn('status', [ClaimNotice::STATUS_RESOLVED, ClaimNotice::STATUS_CLOSED])->count(),
                'cost' => $monthIncidents->sum('actual_cost') ?? 0,
            ];
        })->sortKeys();
        
        return [
            'open_incidents' => $openIncidents,
            'resolved_incidents' => $resolvedIncidents,
            'total_incidents' => $incidents->count(),
            'incidents_by_type' => $incidentsByType,
            'incidents_by_priority' => $incidentsByPriority,
            'incidents_by_vehicle' => $incidentsByVehicle,
            'incidents_by_driver' => $incidentsByDriver,
            'monthly_trends' => $monthlyTrends,
            'average_resolution_time_days' => round($averageResolutionTime, 1),
            'frequency_per_10000km' => $frequencyPer10000km,
            'total_estimated_cost' => $totalEstimatedCost,
            'total_actual_cost' => $totalActualCost,
            'average_incident_cost' => round($averageIncidentCost, 2),
            'recent_incidents' => $recentIncidents->values()
        ];
    }

    /**
     * Générer le rapport financier par contrat (leasing uniquement)
     */
    public function getFinancialContractReport(string $leasingContractId, Carbon $startDate, Carbon $endDate): array
    {
        $contract = LeasingContract::findOrFail($leasingContractId);
        
        return $this->getLeasingContractFinancialReport($contract, $startDate, $endDate);
    }

    /**
     * Générer le rapport de rentabilité par véhicule
     */
    public function getVehicleProfitabilityReport(string $vehicleId, Carbon $startDate, Carbon $endDate, string $perspective = 'manager'): array
    {
        $vehicle = Vehicle::findOrFail($vehicleId);
        
        if ($perspective === 'manager') {
            return $this->getManagerPerspectiveProfitability($vehicle, $startDate, $endDate);
        } else {
            return $this->getOwnerPerspectiveProfitability($vehicle, $startDate, $endDate);
        }
    }

    // Méthodes privées d'assistance

    private function generateUtilizationEvolution(string $companyAccountId, Carbon $startDate, Carbon $endDate): array
    {
        $evolutionData = [];
        $totalDays = $startDate->diffInDays($endDate);
        $interval = max(1, intval($totalDays / 9)); // 10 points total
        
        $companyAccount = CompanyAccount::find($companyAccountId);
        $vehicleCategory = $companyAccount ? $companyAccount->company->vehicle_category : null;
        $vehiclesQuery = Vehicle::where('company_account_id', $companyAccountId);
        if ($vehicleCategory) {
            $vehiclesQuery->where('vehicle_category', $vehicleCategory);
        }
        $totalVehicles = $vehiclesQuery->count();
        
        for ($i = 0; $i < 10; $i++) {
            $currentDate = $startDate->copy()->addDays($i * $interval);
            $endOfPeriod = $currentDate->copy()->addDays($interval);
            
            // Ensure we don't go beyond the end date
            if ($endOfPeriod->gt($endDate)) {
                $endOfPeriod = $endDate->copy();
            }
            
            // Use the updated getActiveVehiclesCount method
            $activeVehicles = $this->getActiveVehiclesCount($companyAccountId, $currentDate, $endOfPeriod);
            
            $utilizationRate = $totalVehicles > 0 ? ($activeVehicles / $totalVehicles) * 100 : 0;
            
            $evolutionData[] = [
                'date' => $currentDate->format('Y-m-d'),
                'date_formatted' => $currentDate->format('d/m'),
                'utilization_rate' => round($utilizationRate, 1),
                'active_vehicles' => $activeVehicles,
                'total_vehicles' => $totalVehicles
            ];
        }
        
        return $evolutionData;
    }

    private function getActiveVehiclesCount(string $companyAccountId, Carbon $startDate, Carbon $endDate): int
    {
        $companyAccount = CompanyAccount::find($companyAccountId);
        $vehicleCategory = $companyAccount ? $companyAccount->company->vehicle_category : null;
        $vehiclesQuery = Vehicle::where('company_account_id', $companyAccountId);
        if ($vehicleCategory) {
            $vehiclesQuery->where('vehicle_category', $vehicleCategory);
        }
        $vehicles = $vehiclesQuery->get();
        $vehicleIds = $vehicles->pluck('id')->toArray();

        // Get the company account and its contract type
        if (!$companyAccount || !$companyAccount->company) {
            return 0;
        }

        $contractType = $companyAccount->company->contract_type;
        if ($contractType === ContractTypeEnum::MANAGEMENT) {
            // For MANAGEMENT contracts, count vehicles with trip data in the period
            return TripData::whereBetween('start_time', [$startDate, $endDate])
                ->whereIn('vehicle', $vehicleIds)
                ->distinct('vehicle')
                ->count('vehicle');
        } else {
            // For other contract types, count vehicles with driver assignments in the period
            return DriverAssignment::whereIn('vehicle_id', $vehicleIds)
                ->where(function ($query) use ($startDate, $endDate) {
                    $query->whereBetween('assigned_from', [$startDate, $endDate])
                          ->orWhere(function ($q) use ($startDate, $endDate) {
                              $q->where('assigned_from', '<=', $endDate)
                                ->where('assigned_to', '>=', $startDate);
                          });
                })
                ->distinct('vehicle_id')
                ->count('vehicle_id');
        }
    }

    private function calculateAverageDowntime(string $companyAccountId, Carbon $startDate, Carbon $endDate): float
    {
        $vehicles = $this->getFilteredVehiclesQuery($companyAccountId)->get();
        $totalDowntime = 0;
        $vehicleCount = 0;
        
        foreach ($vehicles as $vehicle) {
            $gpsData = $vehicle->gpsData()
                ->whereBetween('gps_time', [$startDate, $endDate])
                ->orderBy('gps_time')
                ->get();
            
            $downtime = 0;
            $lastMovingTime = null;
            
            foreach ($gpsData as $data) {
                if ($data->speed > 5) { // En mouvement
                    $lastMovingTime = Carbon::parse($data->gps_time);
                } elseif ($lastMovingTime && $data->speed <= 5) {
                    $downtime += $lastMovingTime->diffInMinutes(Carbon::parse($data->gps_time));
                }
            }
            
            $totalDowntime += $downtime;
            $vehicleCount++;
        }
        
        return $vehicleCount > 0 ? ($totalDowntime / $vehicleCount) / 60 : 0; // Convertir en heures
    }

    private function getVehiclesNeedingAttention(string $companyAccountId, ?string $vehicleOwnerId = null): Collection
    {
        $query = $this->getFilteredVehiclesQuery($companyAccountId)
            ->where(function ($query) {
                $query->where('status', 'En maintenance')
                      ->orWhereHas('maintenances', function ($q) {
                          $q->where('status', 'scheduled')
                          ->orwhere('status', 'En attente')
                            ->orWhere('maintenance_start_date', '<=', Carbon::now()->addDays(7));
                      });
            })
            ->with(['maintenances' => function ($query) {
                $query->where('status', 'scheduled')
                          ->orwhere('status', 'En attente')
                      ->orWhere('maintenance_start_date', '<=', Carbon::now()->addDays(7));
            }]);
            
        if ($vehicleOwnerId) {
            $leasingContracts = LeasingContract::where('vehicle_owner_id', $vehicleOwnerId)->get();
            //filter leasing contracts to take active contracts
            $activeLeasingContracts = $leasingContracts->filter(function ($contract)  {
                return $contract->start_date <= now() && $contract->end_date >= now();
            });

            $query->whereIn('leasing_contract_id', $activeLeasingContracts->pluck('id'));
        }
        
        return $query->get();
    }

    /**
     * Calculate total distance traveled by a driver across all assigned vehicles
     * within a specified date range using driver assignments and GPS odometer data
     */
    public function calculateDriverDistance(string $driverId, Carbon $startDate, Carbon $endDate): float
    {
        // Get all driver assignments within the date range
        $assignments = DriverAssignment::where('driver_id', $driverId)
            ->whereBetween('assigned_from', [$startDate, $endDate])
            ->get();

        if ($assignments->isEmpty()) {
            return 0;
        }

        $totalDistance = 0;

        // For each assignment, calculate distance for the assigned vehicle
        foreach ($assignments as $assignment) {
            $vehicleDistance = $this->calculateVehicleDistanceFromGPS(
                $assignment->vehicle_id, 
                $startDate, 
                $endDate
            );
            
            $totalDistance += $vehicleDistance;
        }

        return round($totalDistance, 2);
    }

    /**
     * Calculate distance for a specific vehicle using GPS odometer data
     */
    private function calculateVehicleDistanceFromGPS(string $vehicleId, Carbon $startDate, Carbon $endDate): float
    {
        // Get unique GPS data for the vehicle within date range, ordered by time
        $gpsData = VehicleGpsData::where('vehicle', $vehicleId)
            ->whereBetween('gps_time', [$startDate, $endDate])
            ->whereNotNull('odometer')
            ->distinct()
            ->pluck('odometer');

        if ($gpsData->isEmpty() || $gpsData->count() < 2) {
            return 0;
        }

        // Calculate distance as difference between max and min odometer readings
        $maxOdometer = $gpsData->max();
        $minOdometer = $gpsData->min();
        $distance = $maxOdometer - $minOdometer;

        // Return only positive distances (handle odometer resets)
        return max(0, $distance);
    }

    private function calculateDriverPerformance(string $driverId, Carbon $startDate, Carbon $endDate, ?string $companyAccountId = null, ?string $vehicleCategory = null): array
    {
        // Get driver info once
        $driver = Driver::find($driverId);
        if (!$driver) {
            return $this->getEmptyDriverPerformance();
        }

        // Get driver assignments for the period to reduce repeated queries
        $assignments = DriverAssignment::where('driver_id', $driverId)
            ->whereBetween('assigned_from', [$startDate, $endDate])
            ->with('vehicle')
            ->get();

        $assignedVehicleIds = $assignments->pluck('vehicle_id')->unique();

        // Build base vehicle query with filters
        $vehicleQuery = function ($q) use ($companyAccountId, $vehicleCategory, $assignedVehicleIds) {
            $q->whereIn('id', $assignedVehicleIds);
            
            if ($companyAccountId) {
                $q->where('company_account_id', $companyAccountId);
            }
            
            if ($vehicleCategory) {
                $q->where('vehicle_category', $vehicleCategory);
            }
        };

        // Calculate incidents count with optimized query (including claim notices)
        $claimNoticesCount = ClaimNotice::where('driver_id', $driverId)
            ->whereBetween('claim_date', [$startDate, $endDate])
            ->when($companyAccountId || $vehicleCategory, function ($query) use ($vehicleQuery) {
                $query->whereHas('vehicle', $vehicleQuery);
            })
            ->count();

        // Calculate incident alerts count for all violation types
        $alertsCount = 0;
        if (class_exists('App\Models\IncidentAlert')) {
            // Get company settings for tolerance counts
            $companySettings = null;
            if ($companyAccountId) {
                $companySettings = CompanyAccountSettings::where('company_account_id', $companyAccountId)->first();
            }
            // Define alert categories with their default tolerance and mapping
            $alertCategories = [
                \App\Models\IncidentAlert::ALERT_SPEED_LIMIT => [
                    'tolerance' => 5,
                    'alert_type' => 'speed_limit',
                    'tolerance_count' => 'tolerance_count'
                ],
                \App\Models\IncidentAlert::ALERT_WORKING_ZONE => [
                    'tolerance' => 5,
                    'alert_type' => 'geofence_violation',
                    'tolerance_count' => 'tolerance_count'
                ],
                \App\Models\IncidentAlert::ALERT_PARKING_ZONE => [
                    'tolerance' => 5,
                    'alert_type' => 'parking_violation',
                    'tolerance_count' => 'tolerance_count'
                ],
                \App\Models\IncidentAlert::ALERT_AFTER_HOURS => [
                    'tolerance' => 5,
                    'alert_type' => 'working_hours_violation',
                    'tolerance_count' => 'tolerance_count'
                ],
                \App\Models\IncidentAlert::ALERT_LATE_START => [
                    'tolerance' => 5,
                    'alert_type' => 'working_hours_violation',
                    'tolerance_count' => 'tolerance_count'
                ],
                \App\Models\IncidentAlert::ALERT_ABSENT_DRIVER => [
                    'tolerance' => 5,
                    'alert_type' => 'absent_driver',
                    'tolerance_count' => 'tolerance_count'
                ],
            ];

            // Calculate excess alerts for each category
            foreach ($alertCategories as $category => $config) {
                // Get tolerance count from settings or use default
                $toleranceCount = $config['tolerance'];

                if ($companySettings && isset($companySettings->settings['incident_parameters'][$config['alert_type']][$config['tolerance_count']])) {
                    $toleranceCount = (int) $companySettings->settings['incident_parameters'][$config['alert_type']][$config['tolerance_count']] ?? $toleranceCount;
                }

                // Get total alerts for this category
                $totalCategoryAlerts = \App\Models\IncidentAlert::where('driver_id', $driverId)
                    ->where('alert_category', $category)
                    ->whereBetween('alert_date', [$startDate, $endDate])
                    ->sum('alert_count');
                $total=$totalCategoryAlerts - $toleranceCount;
                // Add excess alerts (only count alerts above tolerance)
                $alertsCount += max(0, $totalCategoryAlerts - $toleranceCount);
            }
        }

        // Total incidents count = claim notices + excess incident alerts (all categories)
        $incidentsCount = $claimNoticesCount + $alertsCount;

        // Calculate revenue with optimized query
        $totalRevenue = DriverPayment::where('driver_id', $driverId)
            ->whereBetween('payment_date', [$startDate, $endDate])
            ->when($companyAccountId || $vehicleCategory, function ($query) use ($vehicleQuery) {
                $query->whereHas('vehicle', $vehicleQuery);
            })
            ->sum('pay_amount') ?? 0;

        // Calculate trips using driver name
        $totalTrips = $driver->full_name ? 
            TripData::where('driver_name', $driver->full_name)
                ->whereBetween('start_time', [$startDate, $endDate])
                ->count() : 0;

        // Calculate total distance
        $totalDistance = $this->calculateDriverDistance($driverId, $startDate, $endDate);

        // Calculate maintenance costs for assigned vehicles
        $maintenanceCosts = VehicleMaintenance::whereHas('vehicle', $vehicleQuery)
            ->whereBetween('maintenance_start_date', [$startDate, $endDate])
            ->sum('maintenance_cost') ?? 0;

        // Calculate performance metrics
        $safetyScore = max(0, 100 - $incidentsCount);
        
        $energyEfficiency = ($totalRevenue > 0 && $totalDistance > 0) ? 
            ($totalRevenue / $totalDistance) : 0;
        
        // Fix productivity calculation: avoid division by zero and use proper logic
        $productivity = ($totalRevenue > 0 && $maintenanceCosts >= 0) ? 
            ($totalRevenue  / max($maintenanceCosts, 1)) * 100 : 0;
        // Ensure productivity is capped at 100
        $productivity = min($productivity, 100);
        
        // Weighted performance score
        $performanceScore = (0.4 * $safetyScore) + (0.4 * $productivity) + (0.2 * $energyEfficiency);

        return [
            'safety_score' => round($safetyScore, 1),
            'rendement_energetique' => round($energyEfficiency, 2),
            'performance_score' => round($performanceScore, 1),
            'total_revenue' => $totalRevenue,
            'total_trips' => $totalTrips,
            'total_distance' => round($totalDistance, 2),
            'incidents_count' => $incidentsCount,
            'maintenance_costs' => $maintenanceCosts,
            'productivity' => round($productivity, 1)
        ];
    }

    /**
     * Return empty performance data structure
     */
    private function getEmptyDriverPerformance(): array
    {
        return [
            'safety_score' => 0,
            'rendement_energetique' => 0,
            'performance_score' => 0,
            'total_revenue' => 0,
            'total_trips' => 0,
            'total_distance' => 0,
            'incidents_count' => 0,
            'maintenance_costs' => 0,
            'productivity' => 0
        ];
    }

    private function detectFuelAnomalies(array $fuelData): array
    {
        $anomalies = [];
        $averageConsumption = collect($fuelData)->avg('consumption_per_100km');
        
        foreach ($fuelData as $data) {
            if ($data['consumption_per_100km'] > $averageConsumption * 1.15) {
                $anomalies[] = [
                    'vehicle' => $data['vehicle'],
                    'consumption' => $data['consumption_per_100km'],
                    'deviation_percentage' => $averageConsumption > 0 ? (($data['consumption_per_100km'] - $averageConsumption) / $averageConsumption) * 100 : 0
                ];
            }
        }
        
        return $anomalies;
    }

    private function getLeasingContractFinancialReport(LeasingContract $contract, Carbon $startDate, Carbon $endDate): array
    {
        $rentPayments = RentPayment::where('leasing_contract_id', $contract->id)
            ->whereBetween('due_date', [$startDate, $endDate])
            ->orWhereBetween('paid_at', [$startDate, $endDate])
            ->get();
        
        $totalDue = $rentPayments->sum('amount_due');
        $totalPaid = $rentPayments->sum('amount_paid');
        $balance = $totalDue - $totalPaid;
        
        return [
            'contract_type' => 'leasing',
            'contract' => $contract,
            'total_rent_due' => $totalDue,
            'total_rent_received' => $totalPaid,
            'balance' => $balance,
            'payment_history' => $rentPayments,
            'contract_status' => $this->getContractStatus($contract)
        ];
    }


    private function getManagerPerspectiveProfitability(Vehicle $vehicle, Carbon $startDate, Carbon $endDate): array
    {
        
        
        // Get company contract type to determine cost calculation
        $companyAccount = $vehicle->companyAccount ?? null;
        $contractType = $companyAccount && $companyAccount->company 
            ? $companyAccount->company->contract_type 
            : null;
        
        
            // Calcul des charges
        $maintenanceCost = VehicleMaintenance::where('vehicle_id', $vehicle->id)
            ->whereBetween('maintenance_start_date', [$startDate, $endDate])
            ->sum('maintenance_cost') ?? 0;
        
        $fuelCost = $this->calculateFuelCost($vehicle->id, $startDate, $endDate);
        
        // Calculate leasing cost based on contract type
        $leasingCost = 0;
        if ($contractType === ContractTypeEnum::LEASING) {
            // For leasing contracts, include leasing cost if vehicle has an active leasing contract
            if ($vehicle->leasingContract && $vehicle->leasingContract->start_date <= now() && $vehicle->leasingContract->end_date >= now()) {
                $leasingCost = $this->calculateLeasingCost($vehicle, $startDate, $endDate);
            }
        }
        // For management contracts, leasing cost remains 0
        
        // Calculate total charges based on contract type
        if ($contractType === ContractTypeEnum::LEASING) {
            $totalCharges = $maintenanceCost + $fuelCost + $leasingCost;
            $revenue = RentPayment::where('leasing_contract_id', $vehicle->leasingContract->id)
            ->whereBetween('paid_at', [$startDate, $endDate])
            ->sum('amount_paid') ?? 0;
        } else {
            // Management contract or other: only maintenance + fuel
            $totalCharges = $maintenanceCost + $fuelCost;
            $revenue = DriverPayment::where('vehicle_id', $vehicle->id)
            ->whereBetween('payment_date', [$startDate, $endDate])
            ->sum('pay_amount') ?? 0;
        }
        
        $netResult = $revenue - $totalCharges;
        
        $distance = VehicleGpsData::where('vehicle', $vehicle->id)
            ->whereBetween('gps_time', [$startDate, $endDate])
            ->sum('odometer') ?? 0;

        // Protection contre la division par zéro
        $costPerKm = $distance > 0 ? $totalCharges / $distance : 0;
        
        return [
            'perspective' => 'manager',
            'vehicle' => $vehicle,
            'gross_revenue' => $revenue,
            'total_charges' => $totalCharges,
            'net_result' => $netResult,
            'cost_per_km' => $costPerKm,
            'contract_type' => $contractType,
            'breakdown' => [
                'maintenance_cost' => $maintenanceCost,
                'fuel_cost' => $fuelCost,
                'leasing_cost' => $leasingCost
            ]
        ];
    }

    private function getOwnerPerspectiveProfitability(Vehicle $vehicle, Carbon $startDate, Carbon $endDate): array
    {
        // Get company contract type for consistency
        $companyAccount = $vehicle->companyAccount ?? null;
        $contractType = $companyAccount && $companyAccount->company 
            ? $companyAccount->company->contract_type 
            : null;
            
        $rentReceived = 0;
        if ($vehicle->leasingContract) {
            $rentReceived = RentPayment::where('leasing_contract_id', $vehicle->leasingContract->id)
                ->whereBetween('paid_at', [$startDate, $endDate])
                ->sum('amount_paid') ?? 0;
        } 
        
        $knownCharges = VehicleMaintenance::where('vehicle_id', $vehicle->id)
            ->whereBetween('maintenance_start_date', [$startDate, $endDate])
            ->sum('maintenance_cost') ?? 0;
        
        $netProfitability = $rentReceived - $knownCharges;
        
        return [
            'perspective' => 'owner',
            'vehicle' => $vehicle,
            'asset_revenue' => $rentReceived,
            'known_charges' => $knownCharges,
            'net_profitability' => $netProfitability,
            'contract_type' => $contractType
        ];
    }

    private function calculateFuelCost(string $vehicleId, Carbon $startDate, Carbon $endDate): float
    {
        $distance = VehicleGpsData::where('vehicle', $vehicleId)
            ->whereBetween('gps_time', [$startDate, $endDate])
            ->sum('odometer') ?? 0;
        
        // Simulation (à remplacer par de vraies données)
        return $distance * 0.08 * 650; // 8L/100km * 650 FCFA/litre
    }

    private function calculateLeasingCost(Vehicle $vehicle, Carbon $startDate, Carbon $endDate): float
    {
        if (!$vehicle->leasingContract) {
            return 0;
        }
        
        $contractStartDate = Carbon::parse($vehicle->leasingContract->start_date);
        $contractEndDate = Carbon::parse($vehicle->leasingContract->end_date);
        
        // Calculate effective start date (later of contract start or provided start date)
        $effectiveStartDate = $contractStartDate->gt($startDate) ? $contractStartDate : $startDate;
        
        // Calculate effective end date (earlier of contract end or provided end date)
        $effectiveEndDate = $contractEndDate->lt($endDate) ? $contractEndDate : $endDate;
        
        // If effective start is after effective end, no overlap exists
        if ($effectiveStartDate->gt($effectiveEndDate)) {
            return 0;
        }
        
        $months = $effectiveStartDate->diffInMonths($effectiveEndDate) + 1;
        //round months to be an integer
        $months = min(1, round($months));
        return $vehicle->leasingContract->fixed_rent_amount * $months;
    }

    private function getContractStatus(LeasingContract $contract): string
    {
        $now = Carbon::now();
        
        if ($now->lt($contract->start_date)) {
            return 'future';
        } elseif ($now->gt($contract->end_date)) {
            return 'expired';
        } else {
            // Vérifier les retards de paiement
            $overduePayments = RentPayment::where('leasing_contract_id', $contract->id)
                ->where('due_date', '<', $now)
                ->where('status', '!=', 'paid')
                ->count();
            
            return $overduePayments > 0 ? 'overdue' : 'active';
        }
    }

    /**
     * Get detailed vehicle performance data for the table
     */
    private function getVehiclePerformanceDetails(string $companyAccountId, Carbon $startDate, Carbon $endDate, int $page = 1, int $perPage = 10): array
    {
        $allVehicles = $this->getAllVehiclePerformanceDetails($companyAccountId, $startDate, $endDate);
        
        // Implement pagination
        $totalRecords = count($allVehicles);
        $totalPages = ceil($totalRecords / $perPage);
        $currentPage = max(1, min($page, $totalPages));
        $offset = ($currentPage - 1) * $perPage;
        
        $paginatedVehicles = array_slice($allVehicles, $offset, $perPage);
        
        return [
            'data' => $paginatedVehicles,
            'pagination' => [
                'current_page' => $currentPage,
                'total_pages' => $totalPages,
                'total_records' => $totalRecords,
                'per_page' => $perPage,
                'has_previous' => $currentPage > 1,
                'has_next' => $currentPage < $totalPages,
                'from' => $offset + 1,
                'to' => min($offset + $perPage, $totalRecords)
            ]
        ];
    }

    /**
     * Get all vehicle performance details without pagination (for exports)
     */
    public function getAllVehiclePerformanceDetails(string $companyAccountId, Carbon $startDate, Carbon $endDate): array
    {
        $companyAccount = CompanyAccount::find($companyAccountId);
        $vehicleCategory = $companyAccount ? $companyAccount->company->vehicle_category : null;
        $contractType = $companyAccount && $companyAccount->company ? $companyAccount->company->contract_type : null;
        
        $vehiclesQuery = Vehicle::where('company_account_id', $companyAccountId);
        if ($vehicleCategory) {
            $vehiclesQuery->where('vehicle_category', $vehicleCategory);
        }
        $vehicles = $vehiclesQuery->get();
        
        $vehicleDetails = [];
        
        foreach ($vehicles as $vehicle) {
            // Calculate distance using GPS odometer data
            $distance = 0;
            $gpsData = VehicleGpsData::where('vehicle', $vehicle->id)
                ->whereBetween('gps_time', [$startDate, $endDate])
                ->whereNotNull('odometer')
                ->orderBy('gps_time')
                ->get();
            
            if ($gpsData->count() > 1) {
                $firstReading = $gpsData->first()->odometer;
                $lastReading = $gpsData->last()->odometer;
                $odometerDiff = $lastReading - $firstReading;
                
                if ($odometerDiff > 0) {
                    $distance = $odometerDiff;
                }
            }
            
            // Calculate trips based on contract type
            $trips = 0;
            if ($contractType === ContractTypeEnum::MANAGEMENT) {
                $trips = TripData::where('vehicle', $vehicle->id)
                    ->whereBetween('start_time', [$startDate, $endDate])
                    ->count();
            } else {
                $trips = DriverAssignment::where('vehicle_id', $vehicle->id)
                    ->where(function ($query) use ($startDate, $endDate) {
                        $query->whereBetween('assigned_from', [$startDate, $endDate])
                              ->orWhere(function ($q) use ($startDate, $endDate) {
                                  $q->where('assigned_from', '<=', $endDate)
                                    ->where('assigned_to', '>=', $startDate);
                              });
                    })
                    ->count();
            }
            
            // Calculate revenue
            $revenue = DriverPayment::where('vehicle_id', $vehicle->id)
                ->whereBetween('payment_date', [$startDate, $endDate])
                ->sum('pay_amount') ?? 0;
            
            // Calculate downtime (simplified version)
            $downtime = $this->calculateVehicleDowntime($vehicle, $startDate, $endDate);
            
            // Determine status
            $status = $this->getVehicleStatus($vehicle, $startDate, $endDate);
            
            // Get vehicle identifier (plate number or temp plate)
            $vehicleIdentifier = $vehicle->plate_number !== 'PNP' && $vehicle->plate_number 
                ? $vehicle->plate_number 
                : $vehicle->temporary_plate_number;
            
            $vehicleDetails[] = [
                'vehicle_id' => $vehicle->id,
                'vehicle_identifier' => $vehicleIdentifier ?: 'N/A',
                'distance' => round($distance, 2),
                'trips' => $trips,
                'revenue' => round($revenue, 2),
                'downtime' => round($downtime, 2),
                'status' => $status,
                'is_active' => $trips > 0 || $revenue > 0 || $distance > 0
            ];
        }
        
        // Sort by revenue descending
        usort($vehicleDetails, function($a, $b) {
            return $b['revenue'] <=> $a['revenue'];
        });
        
        return $vehicleDetails;
    }
    
    /**
     * Calculate downtime for a specific vehicle
     */
    private function calculateVehicleDowntime(Vehicle $vehicle, Carbon $startDate, Carbon $endDate): float
    {
        $gpsData = $vehicle->gpsData()
            ->whereBetween('gps_time', [$startDate, $endDate])
            ->orderBy('gps_time')
            ->get();
        
        if ($gpsData->count() === 0) {
            return 0;
        }
        
        $totalMinutes = 0;
        $downtimeMinutes = 0;
        $lastTime = null;
        
        foreach ($gpsData as $data) {
            if ($lastTime) {
                $intervalMinutes = $lastTime->diffInMinutes(Carbon::parse($data->gps_time));
                $totalMinutes += $intervalMinutes;
                
                // If speed is 0 or very low, consider it downtime
                if ($data->speed <= 5) {
                    $downtimeMinutes += $intervalMinutes;
                }
            }
            $lastTime = Carbon::parse($data->gps_time);
        }
        
        // Convert to hours and calculate average downtime per day
        $totalHours = $totalMinutes / 60;
        $days = max(1, $startDate->diffInDays($endDate));
        
        return $totalHours > 0 ? ($downtimeMinutes / 60) / $days : 0;
    }
    
    /**
     * Get vehicle status based on recent activity
     */
    private function getVehicleStatus(Vehicle $vehicle, Carbon $startDate, Carbon $endDate): string
    {
        // Check if vehicle has recent activity
        $hasRecentTrips = TripData::where('vehicle', $vehicle->id)
            ->whereBetween('start_time', [$startDate, $endDate])
            ->exists();
        
        $hasRecentPayments = DriverPayment::where('vehicle_id', $vehicle->id)
            ->whereBetween('payment_date', [$startDate, $endDate])
            ->exists();
        
        $hasRecentGPS = VehicleGpsData::where('vehicle', $vehicle->id)
            ->whereBetween('gps_time', [$startDate, $endDate])
            ->exists();
        
        // Check maintenance status
        $hasPendingMaintenance = VehicleMaintenance::where('vehicle_id', $vehicle->id)
            ->where('maintenance_start_date', '<=', Carbon::now())
            ->where(function($query) {
                $query->whereNull('maintenance_end_date')
                      ->orWhere('maintenance_end_date', '>=', Carbon::now());
            })
            ->exists();
        
        if ($hasPendingMaintenance) {
            return 'En maintenance';
        } elseif ($hasRecentTrips && $hasRecentPayments) {
            return 'Actif';
        } elseif ($hasRecentGPS) {
            return 'Disponible';
        } else {
            return 'Inactif';
        }
    }

    /**
     * Méthodes spécifiques pour les propriétaires de véhicules
     * Ces méthodes filtrent par vehicle_owner au lieu de company_account_id
     */

    /**
     * Rapport de maintenance pour un propriétaire de véhicule
     */
    public function getMaintenanceReportForVehicleOwner(string $vehicleOwnerId, Carbon $startDate, Carbon $endDate, ?string $vehicleId = null): array
    {
        $companyAccountId = VehicleOwner::findOrFail($vehicleOwnerId)->company_account_id;
        $query = VehicleMaintenance::whereHas('vehicle', function ($q) use ($vehicleOwnerId) {
            $leasingContracts = LeasingContract::where('vehicle_owner_id', $vehicleOwnerId)->get();
            //filter leasing contracts to take active contracts
            $activeLeasingContracts = $leasingContracts->filter(function ($contract)  {
                return $contract->start_date <= now() && $contract->end_date >= now();
            });
            $q->whereIn('leasing_contract_id', $activeLeasingContracts->pluck('id'));
        })
        ->whereBetween('maintenance_start_date', [$startDate, $endDate]);
        
        if ($vehicleId) {
            $query->where('vehicle_id', $vehicleId);
        }
        
        $maintenances = $query->get();
        // Coût total de maintenance
        $totalCost = $maintenances->sum('maintenance_cost') ?? 0;
        
        // Temps d'immobilisation
        $totalDowntimeHours = $maintenances->sum(function ($maintenance) {
            if ($maintenance->maintenance_start_date && $maintenance->maintenance_end_date) {
                return Carbon::parse($maintenance->maintenance_start_date)
                    ->diffInHours(Carbon::parse($maintenance->maintenance_end_date));
            }
            return 0;
        });
        
        // Véhicules nécessitant une attention
        $vehiclesNeedingAttention = $this->getVehiclesNeedingAttention($companyAccountId, $vehicleOwnerId);
        
        // Top 5 des interventions
        $topInterventions = $maintenances->groupBy('maintenance_type')
            ->map(function ($group) {
                return $group->count();
            })
            ->sortDesc()
            ->take(5);
        
        return [
            'total_cost' => round($totalCost, 2),
            'total_downtime_hours' => $totalDowntimeHours,
            'vehicles_needing_attention' => $vehiclesNeedingAttention,
            'top_interventions' => $topInterventions,
            'total_interventions' => $maintenances->count(),
            'average_cost_per_intervention' => $maintenances->count() > 0 ? round($totalCost / $maintenances->count(), 2) : 0
        ];
    }

    /**
     * Rapport de consommation de carburant pour un propriétaire de véhicule
     */
    public function getFuelConsumptionReportForVehicleOwner(string $vehicleOwnerId, Carbon $startDate, Carbon $endDate, ?string $vehicleId = null): array
    {
        $leasingContracts = LeasingContract::where('vehicle_owner_id', $vehicleOwnerId)->get();
        //filter leasing contracts to take active contracts
        $activeLeasingContracts = $leasingContracts->filter(function ($contract)  {
            return $contract->start_date <= now() && $contract->end_date >= now();
        });

        // Filter vehicles by owner and active leasing contracts
        $vehiclesQuery = Vehicle::whereIn('leasing_contract_id', $activeLeasingContracts->pluck('id'));
        
        if ($vehicleId) {
            $vehiclesQuery->where('id', $vehicleId);
        }
        
        $vehicles = $vehiclesQuery->get();
        $vehicleIds = $vehicles->pluck('id')->toArray();
        $fuelData = [];
        
        foreach ($vehicles as $vehicle) {
            // Use DriverAssignment for vehicleowner panel data
            $distance = VehicleGpsData::where('vehicle', $vehicle->id)
                ->whereBetween('gps_time', [$startDate, $endDate])
                ->sum('odometer') ?? 0;

            // Simulation de consommation (à remplacer par de vraies données)
            $simulatedFuelLiters = $distance * 0.08; // 8L/100km
            $simulatedFuelCost = $simulatedFuelLiters * 650; // 650 FCFA/litre
            
            $fuelData[] = [
                'vehicle' => $vehicle,
                'distance' => $distance,
                'fuel_liters' => $simulatedFuelLiters,
                'fuel_cost' => $simulatedFuelCost,
                'consumption_per_100km' => $distance > 0 ? ($simulatedFuelLiters / $distance) * 100 : 0
            ];
        }
        
        $totalFuelCost = collect($fuelData)->sum('fuel_cost');
        $totalDistance = collect($fuelData)->sum('distance');
        $totalFuel = collect($fuelData)->sum('fuel_liters');
        $averageConsumption = $totalDistance > 0 ? 
            (collect($fuelData)->sum('fuel_liters') / $totalDistance) * 100 : 0;

        // Generate consumption by period data
        $consumptionByPeriod = $this->generateConsumptionByPeriod($fuelData, $startDate, $endDate);
        
        // Sort vehicles by consumption
        $sortedByConsumption = collect($fuelData)->sortByDesc('consumption_per_100km');
        $highestConsumers = $sortedByConsumption->take(5)->values()->toArray();
        $lowestConsumers = $sortedByConsumption->sortBy('consumption_per_100km')->take(5)->values()->toArray();
        
        // Group by vehicle category
        $consumptionByCategory = $this->generateConsumptionByCategory($fuelData);
        
        // Generate fuel alerts
        $fuelAlerts = $this->generateFuelAlerts($fuelData, $averageConsumption);
        
        // Calculate potential savings
        $potentialSavings = $this->calculatePotentialSavings($fuelData, $averageConsumption);

        return [
            'vehicles' => $fuelData,
            'total_fuel_cost' => round($totalFuelCost, 2),
            'total_fuel' => round($totalFuel, 2),
            'total_distance' => round($totalDistance, 2),
            'average_consumption' => round($averageConsumption, 2),
            'consumption_by_period' => $consumptionByPeriod,
            'highest_consumers' => $highestConsumers,
            'lowest_consumers' => $lowestConsumers,
            'consumption_by_category' => $consumptionByCategory,
            'fuel_alerts' => $fuelAlerts,
            'potential_savings' => $potentialSavings,
            'fuel_efficiency_anomalies' => $this->detectFuelAnomalies($fuelData)
        ];
    }

    /**
     * Rapport d'incidents et sécurité pour un propriétaire de véhicule
     */
    public function getIncidentsSecurityReportForVehicleOwner(string $vehicleOwnerId, Carbon $startDate, Carbon $endDate, ?string $vehicleId = null): array
    {
        $query = ClaimNotice::whereHas('vehicle', function ($q) use ($vehicleOwnerId) {
        $leasingContracts = LeasingContract::where('vehicle_owner_id', $vehicleOwnerId)->get();
        //filter leasing contracts to take active contracts
        $activeLeasingContracts = $leasingContracts->filter(function ($contract)  {
            return $contract->start_date <= now() && $contract->end_date >= now();
        });
            
            $q->whereIn('leasing_contract_id', $activeLeasingContracts->pluck('id'));
            
        })->whereBetween('claim_date', [$startDate, $endDate]);
        
        if ($vehicleId) {
            $query->where('vehicle_id', $vehicleId);
        }
        
        $incidents = $query->get();
        
        // Incidents ouverts vs résolus
        $openIncidents = $incidents->where('status', '!=', 'resolved')->count();
        $resolvedIncidents = $incidents->where('status', 'resolved')->count();
        
        // Répartition par type
        $incidentsByType = $incidents->groupBy('categorie')->map->count();
        
        // Temps moyen de résolution
        $resolvedIncidentsWithDates = $incidents->filter(function ($incident) {
            return $incident->claim_date && $incident->updated_at && $incident->status === 'resolved';
        });
        
        $averageResolutionTime = $resolvedIncidentsWithDates->isEmpty() ? 0 :
            $resolvedIncidentsWithDates->avg(function ($incident) {
                return Carbon::parse($incident->claim_date)->diffInDays($incident->updated_at);
            });
        
        // Fréquence pour 10 000 km
        $totalDistance = VehicleGpsData::whereHas('vehicle', function ($q) use ($vehicleOwnerId) {
            $leasingContracts = LeasingContract::where('vehicle_owner_id', $vehicleOwnerId)->get();
            //filter leasing contracts to take active contracts
            $activeLeasingContracts = $leasingContracts->filter(function ($contract)  {
                return $contract->start_date <= now() && $contract->end_date >= now();
            });
            
            $q->whereIn('leasing_contract_id', $activeLeasingContracts->pluck('id'));
        })->whereBetween('gps_time', [$startDate, $endDate])->sum('odometer') ?? 0;
        
        // Protection contre la division par zéro
        $frequencyPer10000km = $totalDistance > 0 ? ($incidents->count() / $totalDistance) * 10000 : 0;
        
        return [
            'open_incidents' => $openIncidents,
            'resolved_incidents' => $resolvedIncidents,
            'total_incidents' => $incidents->count(),
            'incidents_by_type' => $incidentsByType,
            'average_resolution_time_days' => round($averageResolutionTime, 1),
            'frequency_per_10000km' => round($frequencyPer10000km, 2),
            'recent_incidents' => $incidents->sortByDesc('claim_date')->take(10)->values()
        ];
    }

    /**
     * Rapport de performance de conducteur pour un propriétaire de véhicule
     */
    

    /**
     * Rapport de performance de la flotte pour un propriétaire de véhicule
     */
    public function getFleetPerformanceReportForVehicleOwner(string $vehicleOwnerId, Carbon $startDate, Carbon $endDate, array $filters = []): array
    {
        $leasingContracts = LeasingContract::where('vehicle_owner_id', $vehicleOwnerId)->get();
        //filter leasing contracts to take active contracts
        $activeLeasingContracts = $leasingContracts->filter(function ($contract)  {
            return $contract->start_date <= now() && $contract->end_date >= now();
        });
        $vehiclesQuery = Vehicle::whereIn('leasing_contract_id', $activeLeasingContracts->pluck('id'));
        $vehicles = $vehiclesQuery->get();
        $totalVehicles = $vehicles->count();
        $companyAccountId = VehicleOwner::findOrFail($vehicleOwnerId)->company_account_id;
        // Get page parameter from filters
        $page = isset($filters['page']) ? (int)$filters['page'] : 1;
        $perPage = isset($filters['per_page']) ? (int)$filters['per_page'] : 10;
        
        // Temps d'immobilisation moyen
        $averageDowntime = $this->calculateAverageDowntime($companyAccountId, $startDate, $endDate);
        // Taux d'utilisation
        $activeVehicles = $this->getActiveVehiclesCountForVehicleOwner($vehicleOwnerId, $startDate, $endDate);
        $utilizationRate = $totalVehicles > 0 ? ($activeVehicles / $totalVehicles) * 100 : 0;
        
        // Distance totale
        $totalDistance = 0;
        foreach ($vehicles as $vehicle) {
            $gpsData = VehicleGpsData::where('vehicle', $vehicle->id)
                ->whereBetween('gps_time', [$startDate, $endDate])
                ->whereNotNull('odometer')
                ->orderBy('gps_time')
                ->get();
                
            if ($gpsData->count() >= 2) {
                $firstReading = $gpsData->first();
                $lastReading = $gpsData->last();
                $distance = $lastReading->odometer - $firstReading->odometer;
                $totalDistance += max(0, $distance);
            }
        }
        // Nombre total de voyages
        $totalTrips = DriverAssignment::whereIn('vehicle_id', $vehicles->pluck('id'))
                ->where(function ($query) use ($startDate, $endDate) {
                    $query->whereBetween('assigned_from', [$startDate, $endDate])
                          ->orWhere(function ($q) use ($startDate, $endDate) {
                              $q->where('assigned_from', '<=', $endDate)
                                ->where('assigned_to', '>=', $startDate);
                          });
                })
                ->count();

        
        // Revenus et coûts (simulés pour la démonstration)
        $leasingContractId = $vehicles->first()->leasing_contract_id ?? null;
        $totalRevenue = RentPayment::where('leasing_contract_id', $leasingContractId)
            ->whereBetween('paid_at', [$startDate, $endDate])
            ->sum('amount_paid') ?? 0;
        
        // Données de performance détaillées avec pagination
        $detailedData = $this->getVehiclePerformanceAggregationForVehicleOwner($vehicleOwnerId, $startDate, $endDate, $page, $perPage);
        
        // Évolution du taux d'utilisation
        $utilizationEvolution = $this->generateUtilizationEvolutionForVehicleOwner($vehicleOwnerId, $startDate, $endDate);
        
        return [
            'utilization_rate' => round($utilizationRate, 2),
            'total_distance' => $totalDistance,
            'total_revenue' => $totalRevenue,
            'average_downtime' => round($averageDowntime, 2), // En heures
            'total_trips' => $totalTrips,
            'active_vehicles' => $activeVehicles,
            'total_vehicles' => $totalVehicles,
            'utilization_evolution' => $utilizationEvolution,
            'vehicle_details' => $detailedData['data'],
            'pagination' => $detailedData['pagination'],
            'period' => [
                'start' => $startDate->toDateString(),
                'end' => $endDate->toDateString()
            ] 
        ];
    }

    /**
     * Rapport de rentabilité par véhicule pour un propriétaire de véhicule
     */
    public function getVehicleProfitabilityReportForVehicleOwner(string $vehicleId, Carbon $startDate, Carbon $endDate, string $perspective = 'owner'): array
    {
        $vehicle = Vehicle::findOrFail($vehicleId);
        
        // Use the same logic as getOwnerPerspectiveProfitability method
        return $this->getOwnerPerspectiveProfitability($vehicle, $startDate, $endDate);
    }

    /**
     * Rapport de contrat financier pour un propriétaire de véhicule
     */
    public function getFinancialContractReportForVehicleOwner(string $leasingContractId, Carbon $startDate, Carbon $endDate): array
    {
        $contract = LeasingContract::findOrFail($leasingContractId);
        
        // Vérifier que le contrat concerne des véhicules appartenant au propriétaire connecté
        $contractVehicles = $contract->vehicles()->get();
        
        // Paiements de loyer
        $rentPayments = RentPayment::where('leasing_contract_id', $leasingContractId)
            ->whereBetween('paid_at', [$startDate, $endDate])
            ->orWhereBetween('due_date', [$startDate, $endDate])
            ->get();

        // Calculs financiers
        $totalPayments = $rentPayments->sum('amount_paid');
        $expectedPayments = $rentPayments->sum('amount_due');
        $paymentRate = $expectedPayments > 0 ? ($totalPayments / $expectedPayments) * 100 : 0;
        $balance = $expectedPayments - $totalPayments;
        return [
            'contract' => $contract,
            'vehicles' => $contractVehicles,
            'rent_payments' => $rentPayments,
            'total_payments' => $totalPayments,
            'balance' => $balance,
            'expected_payments' => $expectedPayments,
            'payment_rate' => round($paymentRate, 2),
            'outstanding_amount' => max(0, $expectedPayments - $totalPayments),
            
        ];
    }

    /**
     * Méthodes d'aide pour les propriétaires de véhicules
     */
    private function getActiveVehiclesCountForVehicleOwner(string $vehicleOwnerId, Carbon $startDate, Carbon $endDate): int
    {
        return Vehicle::where('vehicle_owner', $vehicleOwnerId)
            ->whereHas('driverAssignments', function ($q) use ($startDate, $endDate) {
                $q->whereBetween('assigned_from', [$startDate, $endDate]);
            })
            ->count();
    }

    private function getVehiclePerformanceAggregationForVehicleOwner(string $vehicleOwnerId, Carbon $startDate, Carbon $endDate, int $page = 1, int $perPage = 10): array
    {
        $leasingContracts = LeasingContract::where('vehicle_owner_id', $vehicleOwnerId)->get();
        //filter leasing contracts to take active contracts
        $activeLeasingContracts = $leasingContracts->filter(function ($contract)  {
            return $contract->start_date <= now() && $contract->end_date >= now();
        });
        $vehiclesQuery = Vehicle::whereIn('leasing_contract_id', $activeLeasingContracts->pluck('id'));
        $vehicles = $vehiclesQuery->get();        
        $performanceData = [];
        foreach ($vehicles as $vehicle) {
                        // Calculate distance using GPS odometer data
            $distance = 0;
            $gpsData = VehicleGpsData::where('vehicle', $vehicle->id)
                ->whereBetween('gps_time', [$startDate, $endDate])
                ->whereNotNull('odometer')
                ->orderBy('gps_time')
                ->get();
            
            if ($gpsData->count() > 1) {
                $firstReading = $gpsData->first()->odometer;
                $lastReading = $gpsData->last()->odometer;
                $odometerDiff = $lastReading - $firstReading;
                
                if ($odometerDiff > 0) {
                    $distance = $odometerDiff;
                }
            }

            $assignmentCount = DriverAssignment::where('vehicle_id', $vehicle->id)
                ->whereBetween('assigned_from', [$startDate, $endDate])
                ->count();
            $downtime = $this->calculateVehicleDowntime($vehicle, $startDate, $endDate);
            $status = $this->getVehicleStatus($vehicle, $startDate, $endDate);
                        $vehicleIdentifier = $vehicle->plate_number !== 'PNP' && $vehicle->plate_number 
                ? $vehicle->plate_number 
                : $vehicle->temporary_plate_number;

                
            $performanceData[] = [
                'vehicle_id' => $vehicle->id,
                'vehicle_identifier' => $vehicleIdentifier,
                'distance' => round($distance, 2),
                'trips' => $assignmentCount,
                'downtime' => round($downtime, 2),
                'assignment_count' => $assignmentCount,
                'utilization_rate' => rand(60, 95),
                'average_distance' => rand(25, 150),
                'status' => $status,
                'is_active' => $assignmentCount > 0 || $distance > 0

            ];
        }
        
        // Pagination
        $totalRecords = count($performanceData);
        $totalPages = ceil($totalRecords / $perPage);
        $currentPage = max(1, min($page, $totalPages));
        $offset = ($currentPage - 1) * $perPage;
        $paginatedData = array_slice($performanceData, $offset, $perPage);
        
        return [
            'data' => $paginatedData,
            'pagination' => [
                'current_page' => $currentPage,
                'total_pages' => $totalPages,
                'total_records' => $totalRecords,
                'per_page' => $perPage,
                'total' => count($performanceData),
                'total_pages' => ceil(count($performanceData) / $perPage),
                'has_next' => $currentPage < $totalPages,
                'has_prev' => $currentPage > 1,
                'from' => $offset + 1,
                'to' => min($offset + $perPage, $totalRecords)
            ]
        ];
    }

    private function generateUtilizationEvolutionForVehicleOwner(string $vehicleOwnerId, Carbon $startDate, Carbon $endDate): array
    {
        $data = [];
        $current = $startDate->copy();
        
        while ($current->lte($endDate)) {
            $data[] = [
                'date' => $current->toDateString(),
                'rate' => rand(60, 95)
            ];
            $current->addDay();
        }
        
        return $data;
    }

    /**
     * Generate consumption data by time period
     */
    private function generateConsumptionByPeriod(array $fuelData, Carbon $startDate, Carbon $endDate): array
    {
        $periods = [];
        $daysDiff = $startDate->diffInDays($endDate);
        
        if ($daysDiff <= 7) {
            // Daily periods for week or less
            $current = $startDate->copy();
            while ($current->lte($endDate)) {
                $periods[] = [
                    'period' => $current->format('d/m'),
                    'consumption' => collect($fuelData)->sum('fuel_liters') / max(1, count($periods) + 1),
                    'cost' => collect($fuelData)->sum('fuel_cost') / max(1, count($periods) + 1),
                    'distance' => collect($fuelData)->sum('distance') / max(1, count($periods) + 1),
                    'avg_consumption' => rand(6, 12),
                    'evolution' => rand(-10, 10)
                ];
                $current->addDay();
            }
        } elseif ($daysDiff <= 31) {
            // Weekly periods for month
            $current = $startDate->copy()->startOfWeek();
            $weekNumber = 1;
            while ($current->lte($endDate)) {
                $periods[] = [
                    'period' => 'Semaine ' . $weekNumber,
                    'consumption' => collect($fuelData)->sum('fuel_liters') / 4,
                    'cost' => collect($fuelData)->sum('fuel_cost') / 4,
                    'distance' => collect($fuelData)->sum('distance') / 4,
                    'avg_consumption' => rand(6, 12),
                    'evolution' => rand(-10, 10)
                ];
                $current->addWeek();
                $weekNumber++;
            }
        } else {
            // Monthly periods for longer ranges
            $current = $startDate->copy()->startOfMonth();
            while ($current->lte($endDate)) {
                $periods[] = [
                    'period' => $current->format('M Y'),
                    'consumption' => collect($fuelData)->sum('fuel_liters') / max(1, $startDate->diffInMonths($endDate) + 1),
                    'cost' => collect($fuelData)->sum('fuel_cost') / max(1, $startDate->diffInMonths($endDate) + 1),
                    'distance' => collect($fuelData)->sum('distance') / max(1, $startDate->diffInMonths($endDate) + 1),
                    'avg_consumption' => rand(6, 12),
                    'evolution' => rand(-10, 10)
                ];
                $current->addMonth();
            }
        }
        
        return $periods;
    }

    /**
     * Generate consumption data grouped by vehicle category
     */
    private function generateConsumptionByCategory(array $fuelData): array
    {
        $categoryData = [];
        $vehiclesByCategory = collect($fuelData)->groupBy(function ($item) {
            return $item['vehicle']->vehicle_category ?? 'Non spécifié';
        });

        foreach ($vehiclesByCategory as $category => $vehicles) {
            $totalConsumption = $vehicles->sum('fuel_liters');
            $totalCost = $vehicles->sum('fuel_cost');
            $avgConsumption = $vehicles->avg('consumption_per_100km');
            
            $categoryData[] = [
                'category' => $category,
                'vehicle_count' => $vehicles->count(),
                'total_consumption' => $totalConsumption,
                'total_cost' => $totalCost,
                'avg_consumption' => round($avgConsumption, 1),
                'efficiency_rating' => $this->calculateEfficiencyRating($avgConsumption)
            ];
        }

        return $categoryData;
    }

    /**
     * Generate fuel consumption alerts
     */
    private function generateFuelAlerts(array $fuelData, float $averageConsumption): array
    {
        $alerts = [];
        
        foreach ($fuelData as $vehicleData) {
            $consumption = $vehicleData['consumption_per_100km'];
            
            if ($consumption > $averageConsumption * 1.5) {
                $alerts[] = [
                    'type' => 'high_consumption',
                    'title' => 'Consommation excessive',
                    'message' => 'Le véhicule ' . $vehicleData['vehicle']->license_plate . ' consomme ' . round($consumption, 1) . 'L/100km, soit ' . round((($consumption / $averageConsumption) - 1) * 100, 1) . '% au-dessus de la moyenne.',
                    'vehicle' => $vehicleData['vehicle']
                ];
            }
            
            if ($vehicleData['fuel_cost'] > 100000) { // 100,000 FCFA
                $alerts[] = [
                    'type' => 'cost_spike',
                    'title' => 'Coût carburant élevé',
                    'message' => 'Le véhicule ' . $vehicleData['vehicle']->license_plate . ' a généré des coûts de carburant de ' . number_format($vehicleData['fuel_cost'], 0) . ' FCFA.',
                    'vehicle' => $vehicleData['vehicle']
                ];
            }
        }
        
        return $alerts;
    }

    /**
     * Calculate potential savings from fuel optimization
     */
    private function calculatePotentialSavings(array $fuelData, float $averageConsumption): float
    {
        $potentialSavings = 0;
        $targetConsumption = $averageConsumption * 0.85; // 15% improvement target
        
        foreach ($fuelData as $vehicleData) {
            if ($vehicleData['consumption_per_100km'] > $targetConsumption) {
                $excessConsumption = $vehicleData['consumption_per_100km'] - $targetConsumption;
                $distance = $vehicleData['distance'];
                $excessLiters = ($excessConsumption / 100) * $distance;
                $potentialSavings += $excessLiters * 650; // 650 FCFA per liter
            }
        }
        
        return $potentialSavings;
    }

    /**
     * Calculate efficiency rating for a vehicle category
     */
    private function calculateEfficiencyRating(float $avgConsumption): int
    {
        if ($avgConsumption <= 7) {
            return 90; // Excellent
        } elseif ($avgConsumption <= 9) {
            return 75; // Good
        } elseif ($avgConsumption <= 11) {
            return 60; // Average
        } else {
            return 40; // Poor
        }
    }
}
