<?php

namespace App\Models;
use Illuminate\Support\Str;


class VehicleOwner extends BaseModel
{
    protected $table = 'vehicleowner';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'owner_name',
        'owner_email',
        'owner_phone_number',
        'company_account_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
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
    /**
     * The company account associated with this owner.
     */
    public function companyAccount()
    {
        return $this->belongsTo(CompanyAccount::class, 'company_account_id');
    }
}
