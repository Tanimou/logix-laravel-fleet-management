<?php

namespace Database\Seeders;

use App\Models\ClaimNotice;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\CompanyAccount;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ClaimNoticeSeeder extends Seeder
{
    /**
     * Run the database seeder.
     */
    public function run(): void
    {
        // Clear existing data
        DB::table('claimnotice')->delete();
        
        // Get all companies
        $companies = CompanyAccount::all();
        
        if ($companies->isEmpty()) {
            $this->command->warn('No companies found. Please run CompanyAccountSeeder first.');
            return;
        }
        
        $incidentTypes = array_keys(ClaimNotice::getIncidentTypes());
        $statuses = [
            ClaimNotice::STATUS_OPEN,
            ClaimNotice::STATUS_IN_PROGRESS,
            ClaimNotice::STATUS_RESOLVED,
            ClaimNotice::STATUS_CLOSED,
        ];
        $priorities = [
            ClaimNotice::PRIORITY_LOW,
            ClaimNotice::PRIORITY_MEDIUM,
            ClaimNotice::PRIORITY_HIGH,
            ClaimNotice::PRIORITY_CRITICAL,
        ];
        
        $locations = [
            'Avenue Hassan II, Casablanca',
            'Boulevard Mohammed V, Rabat',
            'Route de Fès, Meknès',
            'Autoroute A1, Berrechid',
            'Avenue Atlas, Marrakech',
            'Boulevard Zerktouni, Casablanca',
            'Route Nationale 1, Témara',
            'Avenue des FAR, Salé',
            'Boulevard Al Massira, Agadir',
            'Route de l\'Aéroport, Casablanca',
        ];
        
        $comments = [
            'Collision lors d\'un dépassement par temps pluvieux',
            'Panne moteur en cours de livraison',
            'Accident mineur en stationnement',
            'Crevaison sur autoroute, changement de roue nécessaire',
            'Problème de freinage détecté lors de l\'inspection',
            'Collision avec un autre véhicule à un carrefour',
            'Vandalisme dans zone de stationnement',
            'Problème électrique, véhicule immobilisé',
            'Dégâts causés par grêle pendant orage',
            'Collision avec un animal sur route de campagne',
        ];
        
        $totalClaims = 0;
        
        foreach ($companies as $company) {
            // 80% chance a company has incidents
            if (rand(1, 100) > 80) {
                continue;
            }
            
            // Get vehicles for this company
            $vehicles = Vehicle::where('company_account_id', $company->id)
                             ->where('is_active', true)
                             ->get();
            
            if ($vehicles->isEmpty()) {
                continue;
            }
            
            // Generate 3-15 incidents per company
            $numIncidents = rand(3, 15);
            
            for ($i = 0; $i < $numIncidents; $i++) {
                $vehicle = $vehicles->random();
                
                // Get a driver for this vehicle (80% chance)
                $driver = null;
                if (rand(1, 100) <= 80) {
                    $driver = Driver::where('company_account_id', $company->id)
                                   ->inRandomOrder()
                                   ->first();
                }
                
                $status = $statuses[array_rand($statuses)];
                $priority = $priorities[array_rand($priorities)];
                $incidentType = $incidentTypes[array_rand($incidentTypes)];
                
                // Generate realistic dates (last 6 months)
                $claimDate = Carbon::now()->subDays(rand(1, 180))->subHours(rand(0, 23));
                
                // Resolved incidents should have resolution data
                $resolvedAt = null;
                $resolvedBy = null;
                $resolutionDetails = null;
                
                if (in_array($status, [ClaimNotice::STATUS_RESOLVED, ClaimNotice::STATUS_CLOSED])) {
                    $resolvedAt = $claimDate->copy()->addDays(rand(1, 30));
                    $resolutionDetails = $this->generateResolutionDetails($incidentType);
                }
                
                // Generate costs based on incident type and priority
                $estimatedCost = $this->generateEstimatedCost($incidentType, $priority);
                $actualCost = null;
                
                if (in_array($status, [ClaimNotice::STATUS_RESOLVED, ClaimNotice::STATUS_CLOSED])) {
                    // Actual cost varies from estimated by ±30%
                    $variance = rand(-30, 30) / 100;
                    $actualCost = round($estimatedCost * (1 + $variance), 2);
                }
                
                $claim = ClaimNotice::create([
                    'claim_date' => $claimDate,
                    'claim_location' => $locations[array_rand($locations)],
                    'vehicle_id' => $vehicle->id,
                    'driver_id' => $driver?->id,
                    'incident_type' => $incidentType,
                    'status' => $status,
                    'priority' => $priority,
                    'comment' => $comments[array_rand($comments)],
                    'estimated_cost' => $estimatedCost,
                    'actual_cost' => $actualCost,
                    'resolution_details' => $resolutionDetails,
                    'resolved_at' => $resolvedAt,
                    'resolved_by' => $resolvedBy,
                    'insurance_reference' => $this->generateInsuranceReference(),
                    'is_insured_salaryman' => rand(0, 1),
                    'finding_amicably' => rand(0, 1) ? 'oui' : 'non',
                    'company_account_id' => $company->id,
                    
                    // Legacy fields for compatibility
                    'pc_number' => $driver?->pc_number,
                    'pc_delivrance_date' => $driver?->pc_delivery_date,
                    'categorie' => $driver?->pc_category,
                    'pc_validity_duration' => $driver?->pc_validity_duration,
                    'pc_delivrance_lieu' => $driver?->pc_delivery_lieu,
                ]);
                
                $totalClaims++;
            }
        }
        
        $this->command->info("Generated {$totalClaims} claim notices across {$companies->count()} companies.");
        
        // Display statistics
        $stats = [
            'Total Claims' => ClaimNotice::count(),
            'Open Claims' => ClaimNotice::where('status', ClaimNotice::STATUS_OPEN)->count(),
            'Resolved Claims' => ClaimNotice::where('status', ClaimNotice::STATUS_RESOLVED)->count(),
            'Average Cost' => '€' . number_format(ClaimNotice::whereNotNull('actual_cost')->avg('actual_cost'), 2),
            'Total Cost' => '€' . number_format(ClaimNotice::sum('actual_cost'), 2),
        ];
        
        $this->command->table(['Metric', 'Value'], collect($stats)->map(fn($value, $key) => [$key, $value])->toArray());
    }
    
    private function generateEstimatedCost(string $incidentType, string $priority): float
    {
        $baseCosts = [
            'collision_frontale' => 3500,
            'collision_arriere' => 2500,
            'collision_laterale' => 2800,
            'collision_multiple' => 5000,
            'renversement_vehicule' => 8000,
            'collision_pieton' => 1500,
            'panne_moteur' => 2200,
            'probleme_transmission' => 3200,
            'panne_freins' => 1800,
            'probleme_direction' => 1600,
            'pneu_creve' => 150,
            'panne_electrique' => 800,
            'degats_intemperies' => 1200,
            'inondations' => 4000,
            'feu' => 15000,
            'tempete_sable' => 600,
            'exces_vitesse' => 300,
            'conduite_dangereuse' => 500,
            'conduite_distraite' => 400,
            'vol_vehicule' => 25000,
            'vandalisme' => 1000,
            'defaillance_gps' => 200,
            'probleme_communication' => 100,
            'manque_carburant' => 50,
            'fuite_carburant' => 300,
            'animal_route' => 1500,
            'obstacle_route' => 800,
        ];
        
        $baseCost = $baseCosts[$incidentType] ?? 1000;
        
        // Adjust by priority
        $multiplier = match($priority) {
            ClaimNotice::PRIORITY_CRITICAL => 1.5,
            ClaimNotice::PRIORITY_HIGH => 1.2,
            ClaimNotice::PRIORITY_MEDIUM => 1.0,
            ClaimNotice::PRIORITY_LOW => 0.8,
            default => 1.0,
        };
        
        return round($baseCost * $multiplier * (0.8 + (rand(0, 40) / 100)), 2);
    }
    
    private function generateResolutionDetails(string $incidentType): string
    {
        $resolutions = [
            'collision_frontale' => 'Réparation de la carrosserie avant et remplacement du pare-chocs. Véhicule remis en service.',
            'collision_arriere' => 'Remplacement du feu arrière et réparation de l\'aile. Contrôle technique effectué.',
            'panne_moteur' => 'Remplacement de la pompe à eau défectueuse. Révision complète du système de refroidissement.',
            'pneu_creve' => 'Remplacement du pneu endommagé et vérification de l\'équilibrage des roues.',
            'vandalisme' => 'Remplacement de la vitre brisée et retouche de peinture. Dépôt de plainte effectué.',
        ];
        
        return $resolutions[$incidentType] ?? 'Incident résolu après intervention technique et remise en état du véhicule.';
    }
    
    private function generateInsuranceReference(): string
    {
        return 'ASS-' . date('Y') . '-' . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);
    }
}
