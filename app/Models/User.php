<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;
use App\Notifications\DriverPasswordNotification;
use Illuminate\Support\Facades\Mail;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable; 

class User extends Authenticatable implements AuditableContract
{
    use HasFactory, Notifiable;
    use Auditable;
    protected $table = 'users';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'company_account_id',
        'username',
        'password_hash',
        'password',
        'fcm_token',
        'fcm_tokens',
        'email',
        'name',
        'phone_number',
        'assigned_drivers',
        'profile_id',
        'is_super_user',
        'full_name',
        'is_active',
        'dashboard_params',
        'password_reset_token',
    ];

    protected $casts = [
        'is_super_user'   => 'boolean',
        'is_active'       => 'boolean',
        'assigned_drivers'=> 'array',
        'dashboard_params'=> 'array',
        'fcm_tokens'      => 'array',
        'auditable_id'    => 'string',
        'user_id'         => 'string',
    ];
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
        return $this->password ?? $this->password_hash;
    }
    
    /**
     * Get the name attribute for Filament
     *
     * @return string
     */
    public function getNameAttribute()
    {
        return $this->full_name ?? $this->attributes['name'] ?? $this->attributes['username'] ?? 'User';
    }
    
    /**
     * Get the name to be displayed in Filament panels.
     */
    public function getFilamentName(): string
    {
        return $this->full_name ?? $this->name ?? $this->username ?? 'User';
    }
    
    public function companyAccount()
    {
        return $this->belongsTo(CompanyAccount::class, 'company_account_id');
    }

    public function profile()
    {
        return $this->belongsTo(Profile::class, 'profile_id');
    }
    
    /**
     * Add a FCM token to the user.
     *
     * @param string $token
     * @return void
     */
    public function addFcmToken(string $token): void
    {
        $tokens = $this->fcm_tokens ?? [];
        
        if (!in_array($token, $tokens)) {
            $tokens[] = $token;
            $this->fcm_tokens = $tokens;
            $this->save();
        }
        
        // Also update the legacy fcm_token field for backward compatibility
        if (empty($this->fcm_token)) {
            $this->fcm_token = $token;
            $this->save();
        }
    }
    
    /**
     * Remove a FCM token from the user.
     *
     * @param string $token
     * @return void
     */
    public function removeFcmToken(string $token): void
    {
        $tokens = $this->fcm_tokens ?? [];
        
        if (($key = array_search($token, $tokens)) !== false) {
            unset($tokens[$key]);
            $this->fcm_tokens = array_values($tokens); // Re-index array
            $this->save();
        }
        
        // Update the legacy fcm_token field
        if ($this->fcm_token === $token) {
            $this->fcm_token = count($tokens) > 0 ? $tokens[0] : null;
            $this->save();
        }
    }
    
    /**
     * Get the routing key for Firebase notifications.
     * This is used by the Firebase notification channel.
     * 
     * @return array|null
     */
    public function routeNotificationForFirebase()
    {
        return $this->fcm_tokens;
    }
}
