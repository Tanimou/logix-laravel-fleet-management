<?php

namespace App\Models;
use Illuminate\Support\Str;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable; 

class VehicleContract extends BaseModel implements AuditableContract
{
    use Auditable;
    protected $table = 'vehiclecontract';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'title',
        'contract_start_date',
        'contract_end_date',
        'minimum_amount',
        'maximum_amount',
        'status',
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
    protected $dates = [
        'contract_start_date',
        'contract_end_date',
    ];
    protected $casts = [
        'auditable_id' => 'string',
        'user_id'      => 'string',
    ];
    
    /**
     * Get the fleet records associated with this vehicle contract
     */
    public function fleet()
    {
        return $this->hasMany(Fleet::class, 'vehicle_contract_id');
    }
}
