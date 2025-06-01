<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable; 
class Profile extends BaseModel implements AuditableContract
{
    use HasFactory;
    use Auditable;
    protected $table = 'profile';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type
    // Add this line to disable timestamps
    public $timestamps = false;
    protected $fillable = [
        'profile_name',
        'is_manager',
        'permissions',
        'vehicles',
        'company_account_id',
        'visible_reports',
    ];

    protected $casts = [
        'is_manager'      => 'boolean',
        'permissions'     => 'array',
        'vehicles'        => 'array',
        'visible_reports' => 'array',
        'auditable_id'    => 'string',
        'user_id'         => 'string',
    ];
    /**
     * Boot function to handle model events
     */
    protected static function boot()
    {
        parent::boot();
        
        // Generate a MongoDB-style ID before creating a new record
        static::creating(function ($model) {
            $model->id = (string) Str::uuid();
            // If you want to maintain a MongoDB-like ID format, you could use:
            // $model->id = (string) Str::random(24); // 24 hex chars like MongoDB
        });
    }
    public function companyAccount()
    {
        return $this->belongsTo(CompanyAccount::class, 'company_account_id');
    }
    public function users()
    {
        return $this->hasMany(User::class, 'profile_id');
    }
    // public function vehicles()
    // {
    //     return $this->hasMany(Vehicle::class);
    // }
    
}

