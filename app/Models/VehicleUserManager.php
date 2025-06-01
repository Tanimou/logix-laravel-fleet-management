<?php

namespace App\Models;

class VehicleUserManager extends BaseModel
{
    protected $table = 'vehicle_user_managers';

    protected $fillable = [
        'company_account_id',
        'user_id',
        'vehicle_id',
    ];

    public function companyAccount()
    {
        return $this->belongsTo(CompanyAccount::class, 'company_account_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }
}
