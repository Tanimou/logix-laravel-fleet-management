<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Auth;

class WorkingZone extends Zone
{
    /**
     * The table associated with the model.
     */
    protected $table = 'zones';

    protected $casts = [
        'latitude'  => 'float',
        'longitude' => 'float',

        // even though it's “virtual”, casting tells Eloquent it must be an array
        'location'  => 'array',
    ];

    protected $fillable = [
        'company_account_id',
        'name',
        'address',
        'type',
        'latitude',
        'longitude',
        'radius',
        'location',
    ];

    protected $appends = [
        'location',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::addGlobalScope('working', function (Builder $builder) {
            $builder->where('type', 'working');
        });

        static::creating(function (Zone $zone) {
            $zone->type = 'working';
            $zone->company_account_id = $zone->company_account_id ?? Auth::user()->company_account_id;
        });

        static::addGlobalScope('company', function (Builder $builder) {
            if (Auth::check()) {
                $builder->where('company_account_id', Auth::user()->company_account_id);
            }
        });
    }

    /**
     * Get the available vehicles for this company.
     */
    public function getAvailableVehiclesAttribute()
    {
        return Vehicle::where('company_account_id', Auth::user()->company_account_id)->get();
    }

    /**
     * The vehicles associated with this working zone.
     * Override the parent relationship to explicitly specify foreign keys.
     */
    public function vehicles(): BelongsToMany
    {
        return $this->belongsToMany(Vehicle::class, 'vehicle_zone', 'zone_id', 'vehicle_id');
    }
    public function getLocationAttribute(): array
    {
        return [
            "lat" => (float)$this->latitude,
            "lng" => (float)$this->longitude,
            'formatted_address' => $this->address,
        ];
    }
    public function setLocationAttribute($value): void
    {
        if (! is_array($value)) {
            return;                          // guard against bad payloads
        }

        $this->attributes['latitude']  = $value['lat'] ?? null;
        $this->attributes['longitude'] = $value['lng'] ?? null;

        if (array_key_exists('formatted_address', $value)) {
            $this->attributes['address'] = $value['formatted_address'];
        }
    }
    
    public static function getLatLngAttributes(): array
    {
        return [
            'lat' => 'latitude',
            'lng' => 'longitude',
        ];
    }
    public static function getComputedLocation(): string
    {
        return 'location';
    }

}
