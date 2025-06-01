<?php

namespace App\Models;
use Illuminate\Support\Str;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable; 
class InsurancePolicy extends BaseModel implements AuditableContract
{
    use Auditable;
    protected $table = 'insurancepolicy';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'company_account_id',
        'external_id',
        'name',
        'effective_date',
        'end_date',
        'reference',
        'policy_number',
        'branch', // Will store branch ID
        'carte_brune',
        'territorial_insurance',
        'amount',
        'garantee', // Will store garantee ID
        'description',
        'garage_id', // References Garage (model to be defined later)
        'is_managed',
        'insurance_contract_file',
        'insurance_company_id',
    ];

    protected $casts = [
        'is_managed' => 'boolean',
        'auditable_id' => 'string',
        'user_id' => 'string',
    ];

    public function companyAccount()
    {
        return $this->belongsTo(CompanyAccount::class, 'company_account_id');
    }

    public function branches()
    {
        return $this->belongsTo(Branches::class, 'branch');
    }

    public function garantee()
    {
        return $this->belongsTo(Garantee::class, 'garantee');
    }

    public function insuranceCompany()
    {
        return $this->belongsTo(InsuranceCompany::class, 'insurance_company_id');
    }

    public function garage()
    {
        return $this->belongsTo(Garage::class, 'garage_id');
    }
    /* Boot function to handle model events
     */
    /**
     * Get the vehicles that belong to this insurance policy.
     * This is a many-to-many relationship through the insurancepolicyvehicle table.
     */
    public function vehicles()
    {
        return $this->belongsToMany(Vehicle::class, 'insurancepolicyvehicle', 'insurance_policy_id', 'vehicle_id');
    }

    protected static function boot()
    {
        parent::boot();
        
        // Generate a UUID before creating a new record
        static::creating(function ($model) {
            $model->id = (string) Str::uuid();
        });
    }
}
