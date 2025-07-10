<?php
// filepath: app/Models/Contract.php

namespace App\Models;

use App\Enums\ContractTypeEnum;
use App\Enums\LocationTypeEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

class LeasingContract extends Model
{
    use HasFactory;
    
    protected $table = 'leasingcontracts';
    
    protected $fillable = [
        'title',
        'vehicle_id',
        'vehicle_owner_id',
        'company_id',
        'start_date',
        'end_date',
        'periodicity',
        'location_type',
        'contract_option',
        // Fixed rent
        'fixed_rent_amount',
        // Usage-based rent
        'base_rent_amount',
        'cost_per_km',
        // Revenue-based rent
        'revenue_percentage',
        'minimum_guaranteed_rent',
        // Financial advance
        'financed_amount',
        'months_count',
        'annual_interest_rate',
        // JSON fields
        'options',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'options' => 'array',
        'location_type' => LocationTypeEnum::class,
        'fixed_rent_amount' => 'decimal:2',
        'base_rent_amount' => 'decimal:2',
        'cost_per_km' => 'decimal:2',
        'revenue_percentage' => 'decimal:2',
        'minimum_guaranteed_rent' => 'decimal:2',
        'financed_amount' => 'decimal:2',
        'months_count' => 'integer',
        'annual_interest_rate' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            // Structure the options JSON based on the location type
            $options = [
                'periodicity' => $model->periodicity,
                'location_type' => $model->location_type,
                'contract_option' => $model->contract_option,
            ];

            switch ($model->location_type) {
                case LocationTypeEnum::FIXED:
                    $options['fixed_rent_amount'] = $model->fixed_rent_amount;
                    break;
                case LocationTypeEnum::VARIABLE_USAGE:
                    $options['base_rent_amount'] = $model->base_rent_amount;
                    $options['cost_per_km'] = $model->cost_per_km;
                    break;
                case LocationTypeEnum::VARIABLE_REVENUE:
                    $options['revenue_percentage'] = $model->revenue_percentage;
                    $options['minimum_guaranteed_rent'] = $model->minimum_guaranteed_rent;
                    break;
                case LocationTypeEnum::FINANCIAL_ADVANCE:
                    $options['financed_amount'] = $model->financed_amount;
                    $options['months_count'] = $model->months_count;
                    $options['annual_interest_rate'] = $model->annual_interest_rate;
                    break;
            }
        $user = Auth::user();
        $companyAccount = CompanyAccount::find($user->company_account_id);
        $company = $companyAccount ? $companyAccount->company : null;
            $model->options = $options;
            $model->company_id = $model->company_id ?: $company->id;
        });
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class, 'leasing_contract_id');
    }

    public function vehicleOwner(): BelongsTo
    {
        return $this->belongsTo(VehicleOwner::class, 'vehicle_owner_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
    
    /**
     * Get the rent payments for this leasing contract.
     */
    public function rentPayments(): HasMany
    {
        return $this->hasMany(RentPayment::class, 'leasing_contract_id');
    }
}