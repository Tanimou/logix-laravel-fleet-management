<?php

namespace App\Models;

class DriverAppGpsData extends BaseModel
{
    protected $table = 'driver_app_gps_data';

    protected $fillable = [
        'driver_id',
        'timestamp',
        'latitude',
        'longitude',
        'elevation',
        'speed',
        'course',
        'satellites',
        'accuracy',
        'temperature',
        'heart_rate',
        'cadence',
        'status',
    ];

    protected $dates = [
        'timestamp',
    ];

    protected $casts = [
        'status' => 'array',
    ];

    public function driver()
    {
        return $this->belongsTo(Driver::class, 'driver_id');
    }
}
