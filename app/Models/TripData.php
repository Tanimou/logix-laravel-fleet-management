<?php

namespace App\Models;
use Illuminate\Support\Str;

class TripData extends BaseModel
{
    protected $table = 'tripdata';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = true; // Enable timestamps since table has created_at
    const UPDATED_AT = null; // Disable updated_at since table doesn't have it

    protected $fillable = [
        'vehicle',
        'driver_name',
        'start_time',
        'end_time',
        'start_location',
        'end_location',
        'end_latitude',
        'end_longitude',
        'distance',
        'cost',
        'vendor',
        'company',
        'status',
        'booked_at',
        'payment_method',
        'external_id',
    ];

    protected $dates = [
        'start_time',
        'end_time',
        'booked_at',
    ];

    /**
     * Boot function to handle model events
     */
    protected static function boot()
    {
        parent::boot();
        
        // Generate a UUID before creating a new record
        static::creating(function ($model) {
            $model->id = (string) Str::uuid();
        });
    }

    /**
     * The company account for the trip.
     */
    public function companyAccount()
    {
        return $this->belongsTo(CompanyAccount::class, 'company');
    }

    /**
     * Get the vehicle for this trip
     */
    public function vehicleInfo()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle', 'id');
    }

    /**
     * Get the vendor for this trip
     */
    public function vendorInfo()
    {
        return $this->belongsTo(TripVendorCompany::class, 'vendor', 'code');
    }
}
