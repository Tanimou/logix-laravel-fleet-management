<?php

namespace App\Models;

use Illuminate\Support\Str;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable; 
class DriverPayment extends BaseModel implements AuditableContract
{
    use Auditable;
    protected $table = 'driverpayment';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type
    //protected $with = ['driverAppTransactions'];

        protected $fillable = [
        'driver_id',
        'minimum_amount',
        'maximum_amount',
        'pay_amount',
        'left_amount',
        'is_regenerated',
        'payment_date',
        'payment_type',
        'payment_method',
        'payment_reference',
        'vehicle_id',
        'status',
    ];

    protected $casts = [
        'is_regenerated' => 'boolean',
        'payment_date' => 'datetime',
        'auditable_id' => 'string',
        'user_id' => 'string',
        'minimum_amount' => 'integer',
        'maximum_amount' => 'integer',
        'pay_amount' => 'decimal:2',
        'left_amount' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            $model->id = (string) Str::uuid();
        });
    }

    public function driver()
    {
        return $this->belongsTo(Driver::class, 'driver_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function driverAppTransactions()
    {
        return $this->hasMany(DriverAppTransaction::class, 'payment_id');
    }

    public function toArray()
{
    $array = parent::toArray();
    
    // Convert decimal strings to floats for JSON
    if (isset($array['pay_amount'])) {
        $array['pay_amount'] = (float) $array['pay_amount'];
    }
    if (isset($array['left_amount'])) {
        $array['left_amount'] = (float) $array['left_amount'];
    }
    
    return $array;
}
}
