<?php

namespace App\Models;
use Illuminate\Support\Str;

class VehicleGpsData extends BaseModel
{
    protected $table = 'vehiclegpsdata';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'vehicle',
        'latitude',
        'longitude',
        'speed',
        'odometer',
        'fuel_level',
        'temperature',
        'battery_percentage',
        'external_voltage',
        'gps_time',
        'status',
        'ac_status',
        'door_status',
        'location',
        'poi',
        'ign_status',
        'angle',
        'vendor',
        'company',
    ];

    protected $dates = [
        'gps_time',
    ];

    protected $casts = [
        'door_status' => 'array',
    ];

    // public function vehicle()
    // {
    //     return $this->belongsTo(Vehicle::class, 'vehicle','id');
    // }

    public function vendor()
    {
        return $this->belongsTo(GpsProviderCompany::class, 'vendor');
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
    public function company()
    {
        return $this->belongsTo(Company::class, 'company');
    }
}
