<?php

namespace App\Models;
use Illuminate\Support\Str;
use Carbon\Carbon;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable; 
class ClaimNotice extends BaseModel implements AuditableContract
{
    use Auditable;
    
    protected $table = 'claimnotice';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it's not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    // Status constants
    const STATUS_OPEN = 'open';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_RESOLVED = 'resolved';
    const STATUS_CLOSED = 'closed';
    const STATUS_CANCELLED = 'cancelled';

    // Priority constants
    const PRIORITY_LOW = 'low';
    const PRIORITY_MEDIUM = 'medium';
    const PRIORITY_HIGH = 'high';
    const PRIORITY_CRITICAL = 'critical';

    // Incident types from incident_types.txt
    public static function getIncidentTypes(): array
    {
        return [
            'collision_frontale' => 'Collision frontale',
            'collision_arriere' => 'Collision arrière', 
            'collision_laterale' => 'Collision latérale',
            'collision_multiple' => 'Collision multiple',
            'renversement_vehicule' => 'Renversement de véhicule',
            'collision_pieton' => 'Collision avec un piéton',
            'panne_moteur' => 'Panne de moteur',
            'probleme_transmission' => 'Problème de transmission',
            'panne_freins' => 'Panne de freins',
            'probleme_direction' => 'Problème de direction',
            'pneu_creve' => 'Pneu crevé',
            'panne_electrique' => 'Panne électrique',
            'degats_intemperies' => 'Dégâts causés par des intempéries',
            'inondations' => 'Inondations',
            'feu' => 'Feu',
            'tempete_sable' => 'Tempête de sable',
            'exces_vitesse' => 'Excès de vitesse',
            'conduite_dangereuse' => 'Conduite dangereuse',
            'conduite_distraite' => 'Conduite distraite',
            'vol_vehicule' => 'Vol de véhicule',
            'vandalisme' => 'Vandalisme',
            'defaillance_gps' => 'Défaillance du système de GPS',
            'probleme_communication' => 'Problème de communication',
            'manque_carburant' => 'Manque de carburant',
            'fuite_carburant' => 'Fuite de carburant',
            'animal_route' => 'Animal sur la route',
            'obstacle_route' => 'Obstacle sur la route',
        ];
    }

    public static function getStatusOptions(): array
    {
        return [
            self::STATUS_OPEN => 'Ouvert',
            self::STATUS_IN_PROGRESS => 'En cours',
            self::STATUS_RESOLVED => 'Résolu',
            self::STATUS_CLOSED => 'Fermé',
            self::STATUS_CANCELLED => 'Annulé',
        ];
    }

    public static function getPriorityOptions(): array
    {
        return [
            self::PRIORITY_LOW => 'Faible',
            self::PRIORITY_MEDIUM => 'Moyenne',
            self::PRIORITY_HIGH => 'Haute',
            self::PRIORITY_CRITICAL => 'Critique',
        ];
    }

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
        'status',
        'incident_type',
        'resolution_details',
        'resolved_at',
        'resolved_by',
        'priority',
        'estimated_cost',
        'actual_cost',
        'insurance_reference',
        'company_account_id',
    ];

    protected $casts = [
        'files'                => 'array',
        'is_insured_salaryman' => 'boolean',
        'auditable_id' => 'string',
        'user_id'      => 'string',
        'claim_date' => 'datetime',
        'pc_delivrance_date' => 'date',
        'resolved_at' => 'datetime',
        'estimated_cost' => 'decimal:2',
        'actual_cost' => 'decimal:2',
    ];

    /**
     * Relationships
     */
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

    public function resolvedByUser()
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /**
     * Scopes
     */
    public function scopeOpen($query)
    {
        return $query->where('status', self::STATUS_OPEN);
    }

    public function scopeResolved($query)
    {
        return $query->where('status', self::STATUS_RESOLVED);
    }

    public function scopeByCompany($query, $companyAccountId)
    {
        return $query->where('company_account_id', $companyAccountId);
    }

    public function scopeByIncidentType($query, $incidentType)
    {
        return $query->where('incident_type', $incidentType);
    }

    public function scopeByPriority($query, $priority)
    {
        return $query->where('priority', $priority);
    }

    /**
     * Mutators & Accessors
     */
    public function getStatusLabelAttribute(): string
    {
        return self::getStatusOptions()[$this->status] ?? $this->status;
    }

    public function getPriorityLabelAttribute(): string
    {
        return self::getPriorityOptions()[$this->priority] ?? $this->priority;
    }

    public function getIncidentTypeLabelAttribute(): string
    {
        return self::getIncidentTypes()[$this->incident_type] ?? $this->incident_type;
    }

    public function getIsOpenAttribute(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function getIsResolvedAttribute(): bool
    {
        return $this->status === self::STATUS_RESOLVED;
    }

    public function getResolutionTimeAttribute(): ?int
    {
        if (!$this->resolved_at || !$this->claim_date) {
            return null;
        }
        
        return Carbon::parse($this->claim_date)->diffInDays($this->resolved_at);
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
            
            // Set company_account_id from driver or vehicle if not set
            if (!$model->company_account_id) {
                if ($model->driver_id) {
                    $driver = Driver::find($model->driver_id);
                    if ($driver) {
                        $model->company_account_id = $driver->company_account_id;
                    }
                } elseif ($model->vehicle_id) {
                    $vehicle = Vehicle::find($model->vehicle_id);
                    if ($vehicle) {
                        $model->company_account_id = $vehicle->company_account_id;
                    }
                }
            }
        });

        // Auto-update resolved_at when status changes to resolved
        static::updating(function ($model) {
            if ($model->isDirty('status') && $model->status === self::STATUS_RESOLVED && !$model->resolved_at) {
                $model->resolved_at = now();
            }
        });
    }

    /**
     * Business Logic Methods
     */
    public function resolve(string $resolutionDetails, ?string $resolvedBy = null): void
    {
        $this->update([
            'status' => self::STATUS_RESOLVED,
            'resolution_details' => $resolutionDetails,
            'resolved_at' => now(),
            'resolved_by' => $resolvedBy,
        ]);
    }

    public function reopen(string $reason = null): void
    {
        $this->update([
            'status' => self::STATUS_OPEN,
            'resolution_details' => $reason ? "Réouvert: {$reason}" : null,
            'resolved_at' => null,
            'resolved_by' => null,
        ]);
    }

    public function updateCosts(?float $estimatedCost = null, ?float $actualCost = null): void
    {
        $updates = [];
        
        if ($estimatedCost !== null) {
            $updates['estimated_cost'] = $estimatedCost;
        }
        
        if ($actualCost !== null) {
            $updates['actual_cost'] = $actualCost;
        }
        
        if (!empty($updates)) {
            $this->update($updates);
        }
    }
}
