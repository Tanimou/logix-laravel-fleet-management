<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable; 

class AdminUsers extends Authenticatable implements AuditableContract
{
    use HasFactory, Notifiable;
    use Auditable;
    protected $table = 'adminusers';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it's not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type
    
    protected $fillable = [
        'username',
        'password_hash',
        'email',
        'is_super_admin',
        'admin_profile_id',
        'assigned_companies',
        'full_name',
        'permissions',
        'id',
    ];
    
    protected $casts = [
        'is_super_admin'    => 'boolean',
        'assigned_companies'=> 'array',
        'permissions'       => 'array',
        'auditable_id' => 'string',
        'user_id'      => 'string',
    ];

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
    
    /**
     * Get the password for the user.
     *
     * @return string
     */
    public function getAuthPassword()
    {
        return $this->password_hash;
    }
    
    /**
     * Get the login username to be used by the controller.
     *
     * @return string
     */
    public function getEmailAttribute()
    {
        return $this->attributes['email'] ?? '';
    }
    
    /**
     * Get the name attribute for Filament
     *
     * @return string
     */
    public function getNameAttribute()
    {
        return $this->attributes['full_name'] ?? $this->attributes['username'] ?? 'Admin User';
    }
    
    /**
     * Set the password attribute.
     *
     * @param  string  $value
     * @return void
     */
    public function setPasswordAttribute($value)
    {
        $this->attributes['password_hash'] = $value;
    }

    /**
     * Get the name to be displayed in Filament panels.
     */
    public function getFilamentName(): string
    {
        return $this->full_name ?? $this->username ?? 'Admin User';
    }
    
    public function adminProfile()
    {
        return $this->belongsTo(AdminProfile::class, 'admin_profile_id');
    }
}
