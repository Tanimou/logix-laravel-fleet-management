<?php

namespace App\Models;
use Illuminate\Support\Str;

class Subscription extends BaseModel
{
    protected $table = 'subscription';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'company_id',
        'package_id',
        'vehicle_number',
        'vehicle_unit_price',
        'discount_rate_global',
        'discount_rate_per_vehicle',
        'amount',
        'status',
        'start_date',
        'end_date',
    ];

    protected $dates = [
        'start_date',
        'end_date',
    ];

    /**
     * The company associated with this subscription.
     */
    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    /**
     * The package for this subscription.
     */
    public function package()
    {
        return $this->belongsTo(Package::class, 'package_id');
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
