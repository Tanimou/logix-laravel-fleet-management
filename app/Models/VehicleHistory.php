<?php

namespace App\Models;
use Illuminate\Support\Str;

class VehicleHistory extends BaseModel
{
    protected $table = 'vehicle_histories';

    protected $fillable = [
        'vehicle_id',
        'event',
        'details',
        'user_id',
        'timestamp',
    ];

    protected $casts = [
        'details'   => 'array',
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

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
