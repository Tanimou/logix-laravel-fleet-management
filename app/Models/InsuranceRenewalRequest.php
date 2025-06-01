<?php

namespace App\Models;

class InsuranceRenewalRequest extends BaseModel
{
    protected $table = 'insurancerenewalrequest';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'insurance_policy_id',
        'company_account_id',
        'external_id',
        'request_date',
        'request_status',
        'request_comment',
        'is_allowed',
    ];

    protected $casts = [
        'is_allowed' => 'boolean',
    ];

    public function insurancePolicy()
    {
        return $this->belongsTo(InsurancePolicy::class, 'insurance_policy_id');
    }

    public function companyAccount()
    {
        return $this->belongsTo(CompanyAccount::class, 'company_account_id');
    }
}
