<?php

namespace App\Models;
use Illuminate\Support\Str;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable; 
class DriverAppTransaction extends BaseModel implements AuditableContract
{
    use Auditable;
    protected $table = 'driverapptransaction';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'driver_id',
        'payment_id',
        'amount',
        'wave_transaction_id',
        'transaction_date',
        'status',
        'transaction_type',
        'wave_launch_url',
        'when_expires',
        'when_completed',
        'transaction_status',
    ];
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
    public function driver()
    {
        return $this->belongsTo(Driver::class, 'driver_id');
    }
    protected $casts = [
        'auditable_id' => 'string',
        'user_id'      => 'string',
    ];
    
    public function payment()
    {
        return $this->belongsTo(DriverPayment::class, 'payment_id');
    }
}
