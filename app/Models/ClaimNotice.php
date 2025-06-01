<?php

namespace App\Models;
use Illuminate\Support\Str;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable; 
class ClaimNotice extends BaseModel implements AuditableContract
{
    use Auditable;
    protected $table = 'claimnotice';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'claim_date',
        'claim_location',
        'driver_id',
        'pc_number',
        'pc_delivrance_date',
        'categorie',
        'files',
        'pc_validity_duration',
        'pc_delivrance_lieu',
        'vehicle_id',
        'is_insured_salaryman',
        'finding_amicably',
        'comment',
    ];

    protected $casts = [
        'files'                => 'array',
        'is_insured_salaryman' => 'boolean',
        'auditable_id' => 'string',
        'user_id'      => 'string',
    ];

    public function driver()
    {
        return $this->belongsTo(Driver::class, 'driver_id');
    }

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
    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }
}
