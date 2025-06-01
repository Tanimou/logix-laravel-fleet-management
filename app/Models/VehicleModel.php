<?php

namespace App\Models;

class VehicleModel extends BaseModel
{
    protected $table = 'vehiclemodel';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'name',
        'description',
        'brand_id',
        'type_id',
    ];

    /**
     * Get the brand of the vehicle model.
     */
    public function vehicleBrand()
    {
        return $this->belongsTo(VehicleBrand::class, 'brand_id');
    }

    /**
     * Get the type of the vehicle model.
     */
    public function vehicleType()
    {
        return $this->belongsTo(VehicleType::class, 'type_id');
    }
}
