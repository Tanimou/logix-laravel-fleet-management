<?php

namespace App\Models;

class VehicleBrand extends BaseModel
{
    protected $table = 'vehiclebrand';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'name',
        'description',
        'type_id',
    ];

    /**
     * Get the vehicle type for the brand.
     */
    public function vehicleType()
    {
        return $this->belongsTo(VehicleType::class, 'type_id');
    }
}
