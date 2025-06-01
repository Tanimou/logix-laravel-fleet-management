<?php

namespace App\Models;

class VehicleType extends BaseModel
{
    protected $table = 'vehicletype';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'name',
        'description',
    ];
}
