<?php

namespace App\Models;
use Illuminate\Support\Str;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable; 
class Remainder extends BaseModel implements AuditableContract
{
    use Auditable;
    protected $table = 'remainder';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'company_account_id',
        'vehicle_id',
        'remainder_date',
        'driver_id',
        'amount',
        'status',
        'payment_id',
        'settle_payment_id',
    ];
    protected $casts = [
        'auditable_id' => 'string',
        'user_id'      => 'string',
    ];
    
    public function companyAccount()
    {
        return $this->belongsTo(CompanyAccount::class, 'company_account_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function driver()
    {
        return $this->belongsTo(Driver::class, 'driver_id');
    }

    public function payment()
    {
        return $this->belongsTo(DriverPayment::class, 'payment_id');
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
