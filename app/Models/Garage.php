<?php

namespace App\Models;
use Illuminate\Support\Str;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable; 

class Garage extends BaseModel implements AuditableContract
{
    use Auditable;
    protected $table = 'garage';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'name',
        'description',
        'garage_manager',
        'garage_manager_phone_number',
        'garage_location',
        'lat',
        'long',
        'company_account_id',
        'created_at',
        'updated_at',
        'created_by',
        'is_active',
    ];

    protected $casts = [
        'lat'       => 'float',
        'long'      => 'float',
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'auditable_id' => 'string',
        'user_id'      => 'string',
    ];
    protected static function boot()
    {
        parent::boot();
        
        // Generate a UUID before creating a new record
        static::creating(function ($model) {
            $model->id = (string) Str::uuid();
        });
    }
    public function companyAccount()
    {
        return $this->belongsTo(CompanyAccount::class, 'company_account_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
