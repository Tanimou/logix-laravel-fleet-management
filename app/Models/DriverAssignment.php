<?php

namespace App\Models;
use Illuminate\Support\Str;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable; 
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DriverAssignment extends BaseModel implements AuditableContract
{
    use HasFactory;
    use Auditable;
    protected $table = 'driverassignment';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'vehicle_id',
        'driver_id',
        'assigned_from',
        'assigned_to',
        'check_in_location',
        'check_out_location',
        'status',
    ];

    protected $dates = [
        'assigned_from',
        'assigned_to',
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

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }
    protected $casts = [
        'auditable_id' => 'string',
        'user_id'      => 'string',
    ];
    
    public function driver()
    {
        return $this->belongsTo(Driver::class, 'driver_id');
    }
}
