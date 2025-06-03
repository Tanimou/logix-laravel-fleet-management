<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Zone extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'company_account_id',
        'name',
        'address',
        'type',
        'latitude',
        'longitude',
        'radius',
    ];

    /**
     * The company that owns this zone.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(CompanyAccount::class, 'company_account_id');
    }

    /**
     * The vehicles associated with this zone.
     */
    public function vehicles(): BelongsToMany
    {
        return $this->belongsToMany(Vehicle::class, 'vehicle_zone');
    }

    /**
     * Scope a query to only include parking zones.
     */
    public function scopeParking($query)
    {
        return $query->where('type', 'parking');
    }

    /**
     * Scope a query to only include working zones.
     */
    public function scopeWorking($query)
    {
        return $query->where('type', 'working');
    }

    /**
     * Determine whether this is a parking zone.
     */
    public function isParking(): bool
    {
        return $this->type === 'parking';
    }

    /**
     * Determine whether this is a working zone.
     */
    public function isWorking(): bool
    {
        return $this->type === 'working';
    }
}
