<?php

namespace App\Models;
use Illuminate\Support\Str;


use Illuminate\Database\Eloquent\Factories\HasFactory;

class VehicleMaintenance extends BaseModel
{
    use HasFactory;

    protected $table = 'vehiclemaintenance';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'vehicle_id',
        'maintenance_type',
        'maintenance_responsable',
        'maintenance_responsable_phone_number',
        'maintenance_garage',
        'maintenance_location',
        'status',
        'motif',
        'description',
        'maintenance_start_date',
        'maintenance_start_date_probable',
        'maintenance_end_date',
        'maintenance_end_date_probable',
        'maintenance_cost',
        'maintenance_description',
        'duration',
        'maintenance_file',
    ];

    protected $dates = [
        'maintenance_start_date',
        'maintenance_start_date_probable',
        'maintenance_end_date',
        'maintenance_end_date_probable',
    ];

    protected $casts = [
        'maintenance_file' => 'array',
    ];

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

    public function maintenanceGarage()
    {
        return $this->belongsTo(Garage::class, 'maintenance_garage');
    }
}
