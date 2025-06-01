<?php

namespace App\Models;
use Illuminate\Support\Str;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable; 

class Fleet extends BaseModel implements AuditableContract
{
    use Auditable;
    protected $table = 'fleet';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'company_account_id',
        'vehicle_contract_id',
        'vehicle_ids',
    ];

    protected $casts = [
        'vehicle_ids' => 'array',
        'auditable_id' => 'string',
        'user_id'      => 'string',
    ];

    public function companyAccount()
    {
        return $this->belongsTo(CompanyAccount::class, 'company_account_id');
    }

    public function vehicleContract()
    {
        return $this->belongsTo(VehicleContract::class, 'vehicle_contract_id');
    }

    /* Boot function to handle model events
     */
    protected static function boot()
    {
        parent::boot();
        
        // Generate a UUID before creating a new record
        static::creating(function ($model) {
            $model->id = (string) Str::uuid();
        });
    }
}
