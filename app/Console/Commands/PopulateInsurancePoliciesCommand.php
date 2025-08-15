<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\InsurancePolicy;
use App\Models\InsurancePolicyVehicle;
use App\Models\InsuranceCompany;
use App\Models\Branches;
use App\Models\Garantee;
use App\Models\CompanyAccount;
use App\Models\Vehicle;
use App\Models\Garage;
use Carbon\Carbon;
use Faker\Factory as Faker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PopulateInsurancePoliciesCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'populate:insurance-policies 
                            {--company_account_id= : The company account ID (optional)}
                            {--policies=10 : Number of insurance policies to create}
                            {--dry-run : Show what would be created without actually creating}';

    /**
     * The console command description.
     */
    protected $description = 'Populate InsurancePolicy and InsurancePolicyVehicle tables with realistic Ivory Coast data';

    private $faker;
    private $dryRun = false;
    private $createdPolicies = [];
    private $createdPolicyVehicles = [];
    
    public function __construct()
    {
        parent::__construct();
        $this->faker = Faker::create('fr_FR'); // French locale for realistic names
    }

    public function handle(): int
    {
        $this->info('🛡️ Insurance Policies & Vehicle Assignment System');
        $this->line('=====================================================');
        
        $this->dryRun = $this->option('dry-run');
        
        if ($this->dryRun) {
            $this->warn('🧪 DRY RUN MODE - No actual data will be created');
            $this->line('');
        }

        // Get or select company
        $companyAccountId = $this->getCompanyAccount();
        if (!$companyAccountId) {
            return self::FAILURE;
        }

        // Get number of policies to create
        $policiesCount = (int) $this->option('policies');
        if ($policiesCount <= 0) {
            $policiesCount = $this->ask('How many insurance policies would you like to create?', 10);
            $policiesCount = (int) $policiesCount;
        }

        if ($policiesCount <= 0) {
            $this->error('❌ Invalid number of policies specified.');
            return self::FAILURE;
        }

        // Validate insurance data availability
        if (!$this->validateInsuranceData()) {
            return self::FAILURE;
        }

        // Get available vehicles for assignment
        $availableVehicles = $this->getAvailableVehicles($companyAccountId);
        if ($availableVehicles->isEmpty()) {
            $this->error('❌ No vehicles found for this company to assign insurance policies to.');
            return self::FAILURE;
        }

        $this->info("✅ Found {$availableVehicles->count()} vehicles available for insurance assignment");
        
        if ($this->dryRun) {
            return $this->performDryRun($companyAccountId, $policiesCount, $availableVehicles);
        } else {
            return $this->createInsurancePolicies($companyAccountId, $policiesCount, $availableVehicles);
        }
    }

    private function getCompanyAccount(): ?string
    {
        $companyAccountId = $this->option('company_account_id');
        
        if (!$companyAccountId) {
            $this->info('🏢 Available companies:');
            $companies = CompanyAccount::select('id', 'account_number', 'company_id')->get();
            
            foreach ($companies as $company) {
                $this->line("   • {$company->account_number}: {$company->id}");
            }
            
            $companyAccountId = $this->ask('Enter company account ID');
        }

        $company = CompanyAccount::find($companyAccountId);
        if (!$company) {
            $this->error('❌ Company not found!');
            return null;
        }

        $this->info("✅ Using company: {$company->account_number}");
        return $companyAccountId;
    }

    private function validateInsuranceData(): bool
    {
        $insuranceCompaniesCount = InsuranceCompany::count();
        $branchesCount = Branches::count();
        $garanteesCount = Garantee::count();
        $garagesCount = Garage::count();

        $this->info("🔍 Validating insurance reference data:");
        $this->line("   • Insurance Companies: {$insuranceCompaniesCount}");
        $this->line("   • Branches: {$branchesCount}");
        $this->line("   • Garantees: {$garanteesCount}");
        $this->line("   • Garages: {$garagesCount}");

        if ($insuranceCompaniesCount === 0 || $branchesCount === 0 || $garanteesCount === 0) {
            $this->error('❌ Missing required insurance reference data (companies, branches, or garantees)');
            return false;
        }

        if ($garagesCount === 0) {
            $this->warn('⚠️ No garages found - policies will be created without garage assignments');
        }

        return true;
    }

    private function getAvailableVehicles(string $companyAccountId)
    {
        return Vehicle::where('company_account_id', $companyAccountId)
            ->where('is_active', true)
            ->whereNull('insurance_policy_id') // Only vehicles without existing insurance
            ->select('id', 'plate_number', 'vehicle_category')
            ->get();
    }

    private function performDryRun(string $companyAccountId, int $policiesCount, $availableVehicles): int
    {
        $this->info("🧪 DRY RUN: Creating {$policiesCount} insurance policies for company {$companyAccountId}");
        $this->line('');

        $vehiclesPerPolicy = max(1, floor($availableVehicles->count() / $policiesCount));
        $totalVehicleAssignments = 0;

        for ($i = 1; $i <= $policiesCount; $i++) {
            $policyData = $this->generatePolicyData($companyAccountId);
            
            $this->info("📋 Policy {$i}:");
            $this->line("   • Policy Number: {$policyData['policy_number']}");
            $this->line("   • Reference: {$policyData['reference']}");
            $this->line("   • Company: " . InsuranceCompany::find($policyData['insurance_company_id'])->name);
            $this->line("   • Branch: " . Branches::find($policyData['branch'])->name);
            $this->line("   • Effective: {$policyData['effective_date']} - {$policyData['end_date']}");
            $this->line("   • Amount: {$policyData['amount']} XOF");
            
            // Calculate vehicles to assign to this policy
            $vehiclesForPolicy = min($vehiclesPerPolicy, $availableVehicles->count() - $totalVehicleAssignments);
            if ($i === $policiesCount) {
                // Last policy gets remaining vehicles
                $vehiclesForPolicy = $availableVehicles->count() - $totalVehicleAssignments;
            }
            
            $this->line("   • Vehicles to assign: {$vehiclesForPolicy}");
            
            if ($vehiclesForPolicy > 0) {
                $assignedVehicles = $availableVehicles->slice($totalVehicleAssignments, $vehiclesForPolicy);
                foreach ($assignedVehicles as $vehicle) {
                    $category = $vehicle->vehicle_category ? $vehicle->vehicle_category->value : 'N/A';
                    $this->line("     - {$vehicle->plate_number} ({$category})");
                }
                $totalVehicleAssignments += $vehiclesForPolicy;
            }
            
            $this->line('');
        }

        $this->info("📊 DRY RUN SUMMARY:");
        $this->line("   🛡️ Insurance Policies: {$policiesCount}");
        $this->line("   🚗 Vehicle Assignments: {$totalVehicleAssignments}");
        $this->line("   📝 Policy-Vehicle Records: {$totalVehicleAssignments}");

        return self::SUCCESS;
    }

    private function createInsurancePolicies(string $companyAccountId, int $policiesCount, $availableVehicles): int
    {
        $this->info("🛡️ Creating {$policiesCount} insurance policies...");
        
        $vehiclesPerPolicy = max(1, floor($availableVehicles->count() / $policiesCount));
        $totalVehicleAssignments = 0;

        $progressBar = $this->output->createProgressBar($policiesCount);
        $progressBar->setFormat(' %current%/%max% [%bar%] %percent:3s%% %message%');

        DB::beginTransaction();
        
        try {
            for ($i = 1; $i <= $policiesCount; $i++) {
                $progressBar->setMessage("Creating policy {$i}...");
                $progressBar->advance();

                // Create insurance policy
                $policyData = $this->generatePolicyData($companyAccountId);
                $policy = InsurancePolicy::create($policyData);
                $this->createdPolicies[] = $policy;

                // Calculate and assign vehicles to this policy
                $vehiclesForPolicy = min($vehiclesPerPolicy, $availableVehicles->count() - $totalVehicleAssignments);
                if ($i === $policiesCount) {
                    // Last policy gets remaining vehicles
                    $vehiclesForPolicy = $availableVehicles->count() - $totalVehicleAssignments;
                }

                if ($vehiclesForPolicy > 0) {
                    $assignedVehicles = $availableVehicles->slice($totalVehicleAssignments, $vehiclesForPolicy);
                    
                    foreach ($assignedVehicles as $vehicle) {
                        // Update vehicle's insurance_policy_id
                        Vehicle::where('id', $vehicle->id)->update([
                            'insurance_policy_id' => $policy->id
                        ]);

                        // Create InsurancePolicyVehicle record
                        $policyVehicle = InsurancePolicyVehicle::create([
                            'insurance_policy_id' => $policy->id,
                            'vehicle_id' => $vehicle->id
                        ]);
                        $this->createdPolicyVehicles[] = $policyVehicle;
                    }
                    
                    $totalVehicleAssignments += $vehiclesForPolicy;
                }

                // Small delay to make progress visible
                usleep(100000); // 0.1 second
            }

            DB::commit();
            $progressBar->finish();
            $this->line('');

        } catch (\Exception $e) {
            DB::rollBack();
            $progressBar->finish();
            $this->line('');
            $this->error("❌ Error creating insurance policies: " . $e->getMessage());
            Log::error('Insurance policies creation failed', ['error' => $e->getMessage()]);
            return self::FAILURE;
        }

        $this->displayResults($totalVehicleAssignments);
        return self::SUCCESS;
    }

    private function generatePolicyData(string $companyAccountId): array
    {
        $insuranceCompanies = InsuranceCompany::pluck('id')->toArray();
        $branches = Branches::pluck('id')->toArray();
        $garantees = Garantee::pluck('id')->toArray();
        $garages = Garage::where('company_account_id', $companyAccountId)->pluck('id')->toArray();

        // Generate policy dates (policies valid for 1 year)
        $effectiveDate = $this->faker->dateTimeBetween('-6 months', '+3 months');
        $endDate = (clone $effectiveDate)->modify('+1 year');

        // Generate policy number in realistic format
        $policyNumber = strtoupper($this->faker->randomLetter() . $this->faker->randomLetter()) . 
                       '-' . $this->faker->numberBetween(100000, 999999) . 
                       '-' . date('Y', $effectiveDate->getTimestamp());

        // Generate reference number
        $reference = 'POL-' . strtoupper(Str::random(8));

        // Generate realistic amounts based on Ivory Coast insurance rates
        $amount = $this->faker->numberBetween(150000, 800000); // 150k - 800k XOF typical range

        return [
            'company_account_id' => $companyAccountId,
            'external_id' => 'EXT-' . strtoupper(Str::random(10)),
            'name' => $this->generatePolicyName(),
            'effective_date' => $effectiveDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
            'reference' => $reference,
            'policy_number' => $policyNumber,
            'branch' => $this->faker->randomElement($branches),
            'carte_brune' => $this->faker->boolean(70), // 70% chance of having carte brune
            'territorial_insurance' => $this->faker->boolean(60), // 60% chance
            'amount' => $amount,
            'garantee' => $this->faker->randomElement($garantees),
            'description' => $this->generatePolicyDescription(),
            'garage_id' => !empty($garages) ? $this->faker->randomElement($garages) : null,
            'is_managed' => $this->faker->boolean(80), // 80% managed
            'insurance_company_id' => $this->faker->randomElement($insuranceCompanies),
        ];
    }

    private function generatePolicyName(): string
    {
        $policyTypes = [
            'Police d\'Assurance Auto Tous Risques',
            'Police d\'Assurance Automobile Multirisque',
            'Police d\'Assurance Véhicules Professionnels',
            'Police d\'Assurance Auto Responsabilité Civile',
            'Police d\'Assurance Flotte Véhicules',
            'Police d\'Assurance Automobile Commerciale',
            'Police d\'Assurance Transport Routier',
            'Police d\'Assurance Véhicules de Service'
        ];

        return $this->faker->randomElement($policyTypes);
    }

    private function generatePolicyDescription(): string
    {
        $descriptions = [
            'Police d\'assurance automobile couvrant les dommages matériels, corporels et la responsabilité civile pour véhicules professionnels.',
            'Contrat d\'assurance multirisque automobile incluant vol, incendie, bris de glace et assistance 24h/24.',
            'Police d\'assurance flotte véhicules avec garanties étendues et service de remorquage inclus.',
            'Assurance automobile tous risques avec couverture territoriale CEDEAO et carte brune internationale.',
            'Contrat d\'assurance véhicules commerciaux incluant protection juridique et assistance technique.',
            'Police d\'assurance transport routier avec couverture marchandises et responsabilité transporteur.',
            'Assurance automobile professionnelle avec garantie personnelle du conducteur et véhicule de remplacement.',
            'Contrat multirisque automobile avec extension géographique Afrique de l\'Ouest et assistance rapatriement.'
        ];

        return $this->faker->randomElement($descriptions);
    }

    private function displayResults(int $totalVehicleAssignments): void
    {
        $this->line('');
        $this->info('🎉 Successfully created insurance policies and vehicle assignments!');
        
        $this->line('📊 Creation Summary:');
        $this->line("   🛡️ Insurance Policies Created: " . count($this->createdPolicies));
        $this->line("   🚗 Vehicles Assigned: {$totalVehicleAssignments}");
        $this->line("   📝 Policy-Vehicle Records: " . count($this->createdPolicyVehicles));

        // Display sample policies
        if (count($this->createdPolicies) > 0) {
            $this->line('');
            $this->line('📋 Sample Insurance Policies:');
            
            $sampleCount = min(3, count($this->createdPolicies));
            for ($i = 0; $i < $sampleCount; $i++) {
                $policy = $this->createdPolicies[$i];
                $company = InsuranceCompany::find($policy->insurance_company_id);
                $assignedVehicles = $policy->vehicles()->count();
                
                $this->line("   🛡️ {$policy->policy_number} | {$company->name}");
                $this->line("      📅 {$policy->effective_date} → {$policy->end_date}");
                $this->line("      💰 {$policy->amount} XOF | 🚗 {$assignedVehicles} véhicules");
            }
            
            if (count($this->createdPolicies) > 3) {
                $this->line("... and " . (count($this->createdPolicies) - 3) . " more policies");
            }
        }

        $this->line('');
        $this->info('✅ All insurance policies created with proper vehicle assignments!');
        $this->info('💡 Each vehicle\'s insurance_policy_id field has been updated');
        $this->info('💡 InsurancePolicyVehicle pivot records created for all assignments');
    }
}
