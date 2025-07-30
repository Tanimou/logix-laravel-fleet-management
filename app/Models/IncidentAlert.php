<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable;

class IncidentAlert extends BaseModel implements AuditableContract
{
    use HasFactory, Auditable;

    protected $table = 'incident_alerts';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'driver_id',
        'vehicle_id',
        'company_account_id',
        'alert_category',
        'alert_count',
        'alert_date',
        'alert_details',
    ];

    protected $casts = [
        'alert_date' => 'date',
        'alert_details' => 'array',
        'alert_count' => 'integer',
        'auditable_id' => 'string',
        'user_id' => 'string',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            $model->id = (string) Str::uuid();
        });
    }

    // Relationships
    public function driver()
    {
        return $this->belongsTo(Driver::class, 'driver_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function companyAccount()
    {
        return $this->belongsTo(CompanyAccount::class, 'company_account_id');
    }

    // Alert categories constants
    const ALERT_SPEED_LIMIT = 'speed_limit';
    const ALERT_MAINTENANCE = 'maintenance';
    const ALERT_FUEL_CONSUMPTION = 'fuel_consumption';
    const ALERT_UNAUTHORIZED_USE = 'unauthorized_use';
    const ALERT_WORKING_ZONE = 'working_zone';
    const ALERT_PARKING_ZONE = 'parking_zone';
    const ALERT_AFTER_HOURS = 'after_hours';
    const ALERT_LATE_START = 'late_start';
    const ALERT_ABSENT_DRIVER = 'absent_driver';

    /**
     * Get available alert categories
     */
    public static function getAlertCategories(): array
    {
        return [
            self::ALERT_SPEED_LIMIT => 'Limite de vitesse',
            self::ALERT_MAINTENANCE => 'Maintenance',
            self::ALERT_FUEL_CONSUMPTION => 'Consommation carburant',
            self::ALERT_UNAUTHORIZED_USE => 'Utilisation non autorisée',
            self::ALERT_WORKING_ZONE => 'Zone de travail',
            self::ALERT_PARKING_ZONE => 'Zone de stationnement',
            self::ALERT_AFTER_HOURS => 'Activité après les heures',
            self::ALERT_LATE_START => 'Début en retard',
            self::ALERT_ABSENT_DRIVER => 'Conducteur absent'
        ];
    }

    /**
     * Increment alert count for a specific driver, vehicle and category
     */
    public static function incrementAlert(string $driverId, string $vehicleId, string $companyAccountId, string $category, array $details = []): self
    {
        $alert = self::firstOrCreate(
            [
                'driver_id' => $driverId,
                'vehicle_id' => $vehicleId,
                'alert_category' => $category,
                'alert_date' => now()->toDateString(),
            ],
            [
                'company_account_id' => $companyAccountId,
                'alert_count' => 0,
                'alert_details' => $details,
            ]
        );

        $alert->increment('alert_count');
        
        if (!empty($details)) {
            $alert->update(['alert_details' => array_merge($alert->alert_details ?? [], $details)]);
        }

        return $alert->fresh();
    }
}
