<?php

namespace App\Models;

use Illuminate\Support\Str;
use App\Enums\OwnerTypeEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;

class VehicleOwner extends Authenticatable implements FilamentUser, HasName
{
    use Notifiable,HasFactory;
    
    protected $table = 'vehicleowner';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'owner_name',
        'email',
        'owner_phone_number',
        'company_account_id',
        'is_active',
        'owner_type',
        'owner_password',
        'password_reset_token',
        'fcm_token',
    ];

    protected $hidden = [
        'owner_password',
        'password_reset_token',
        'remember_token',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'owner_type' => OwnerTypeEnum::class,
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
     * The company account associated with this owner.
     */
    public function companyAccount()
    {
        return $this->belongsTo(CompanyAccount::class, 'company_account_id');
    }

    /**
     * Get the password for authentication.
     */
    public function getAuthPassword()
    {
        return $this->owner_password;
    }

    /**
     * Get the name of the password field for authentication.
     */
    public function getAuthPasswordName()
    {
        return 'owner_password';
    }

    /**
     * Check if the provided password matches the user's password.
     */
    public function checkPassword(string $password): bool
    {
        return Hash::check($password, $this->owner_password);
    }

    /**
     * Set and hash a new password.
     */
    public function setPassword(string $password): void
    {
        $this->owner_password = Hash::make($password);
    }

    /**
     * Get the user's display name for Filament.
     */
    public function getFilamentName(): string
    {
        return $this->owner_name ?? $this->email ?? 'Vehicle Owner';
    }

    /**
     * Get the user's name for authentication display.
     */
    public function getName(): string
    {
        return $this->owner_name ?? $this->email ?? 'Vehicle Owner';
    }

    /**
     * Get the user name for Filament (specific method name expected by Filament).
     */
    public function getUserName(): string
    {
        return $this->owner_name ?? $this->email ?? 'Vehicle Owner';
    }

    /**
     * Check if the user can access the Filament panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        // Allow access only if the user is active and for the vehicleowner panel
        return ($this->is_active ?? false) && $panel->getId() === 'vehicleowner';
    }
}
