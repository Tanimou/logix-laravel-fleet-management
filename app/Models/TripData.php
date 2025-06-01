<?php

namespace App\Models;
use Illuminate\Support\Str;

class TripData extends BaseModel
{
    protected $table = 'tripdata';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'vehicle_id',
        'driver_name',
        'start_time',
        'end_time',
        'start_location',
        'end_location',
        'end_latitude',
        'end_longitude',
        'distance',
        'cost',
        'vendor_id',
        'company_account_id',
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
     * The vehicle associated with the trip.
     */
    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    /**
     * The vendor (e.g., Uber, Yango) associated with the trip.
     */
    public function vendor()
    {
        return $this->belongsTo(TripVendorCompany::class, 'vendor_id');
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
    /**
     * The company account for the trip.
     */
    public function companyAccount()
    {
        return $this->belongsTo(CompanyAccount::class, 'company_account_id');
    }
}
