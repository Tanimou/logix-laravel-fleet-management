<?php

namespace App\Models;

class InsuranceRenewal extends BaseModel
{
    protected $table = 'insurancerenewal';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'insurance_renewal_request_id',
        'external_id',
        'insurance_policy_id',
        'renewal_date',
        'renewal_status',
        'renewal_comment',
    ];

    public function renewalRequest()
    {
        return $this->belongsTo(InsuranceRenewalRequest::class, 'insurance_renewal_request_id');
    }

    public function insurancePolicy()
    {
        return $this->belongsTo(InsurancePolicy::class, 'insurance_policy_id');
    }
}
