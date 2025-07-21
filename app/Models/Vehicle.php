<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;
use App\Enums\VehicleCategoryEnum;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable; 
class Vehicle extends BaseModel implements AuditableContract
{
    use HasFactory;
    use Auditable;
    protected $table = 'vehicle';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'company_account_id',
        'vehicle_category',
        'plate_number',
        'temporary_plate_number',
        'vin_number',
        'gps_vendor',
        'insurance_policy_id',
        'external_id',
        'registration_document',
        'technical_inspection',
        'registration_card_file',
        'insurance_card_file',
        'qr_code',
        'isOwned',
        'vehicle_owner',
        'engine_type',
        'status',
        'vehicle_state',
        'fleeti_asset_id',
        'fleeti_gateway_id',
        'is_active',
        'trip_vendor',
        'vehicle_type_id',
        'vehicle_brand_id',
        'vehicle_model_id',
        'technical_inspection_end_date',
        'pickup_start_date',
        'service_start_date',
        'leasing_contract_id',
    ];

    protected $casts = [
        'isOwned'          => 'boolean',
        'is_active'        => 'boolean',
        'vehicle_category' => VehicleCategoryEnum::class,
        'auditable_id'     => 'string',
        'user_id'          => 'string',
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


    public function companyAccount()
    {
        return $this->belongsTo(CompanyAccount::class, 'company_account_id');
    }

    public function gpsVendor()
    {
        return $this->belongsTo(GpsProviderCompany::class, 'gps_vendor');
    }

    public function insurancePolicy()
    {
        return $this->belongsTo(InsurancePolicy::class, 'insurance_policy_id');
    }

    public function vehicleOwner()
    {
        return $this->belongsTo(VehicleOwner::class, 'vehicle_owner');
    }

    public function tripVendor()
    {
        return $this->belongsTo(TripVendorCompany::class, 'trip_vendor');
    }

    public function vehicleType()
    {
        return $this->belongsTo(VehicleType::class, 'vehicle_type_id');
    }

    public function vehicleBrand()
    {
        return $this->belongsTo(VehicleBrand::class, 'vehicle_brand_id');
    }

    public function vehicleModel()
    {
        return $this->belongsTo(VehicleModel::class, 'vehicle_model_id');
    }

    /**
     * The zones this vehicle is assigned to.
     */
    public function zones()
    {
        return $this->belongsToMany(Zone::class, 'vehicle_zone');
    }

    /**
     * The parking zones this vehicle is assigned to.
     */
    public function parkingZones()
    {
        return $this->belongsToMany(Zone::class, 'vehicle_zone')->where('type', 'parking');
    }

    /**
     * The working zones this vehicle is assigned to.
     */
    public function workingZones()
    {
        return $this->belongsToMany(Zone::class, 'vehicle_zone')->where('type', 'working');
    }

    public function leasingContract()
    {
        return $this->belongsTo(LeasingContract::class, 'leasing_contract_id');
    }

    /**
     * Get trip data for this vehicle
     */
    public function tripData()
    {
        return $this->hasMany(TripData::class, 'vehicle', 'id');
    }

    /**
     * Get maintenance records for this vehicle
     */
    public function maintenances()
    {
        return $this->hasMany(VehicleMaintenance::class, 'vehicle_id', 'id');
    }

    /**
     * Get claim notices for this vehicle
     */
    public function claimNotices()
    {
        return $this->hasMany(ClaimNotice::class, 'vehicle_id', 'id');
    }

    /**
     * Get GPS data for this vehicle
     */
    public function gpsData()
    {
        return $this->hasMany(VehicleGpsData::class, 'vehicle', 'id');
    }

    /**
     * Get driver assignments for this vehicle
     */
    public function driverAssignments()
    {
        return $this->hasMany(DriverAssignment::class, 'vehicle_id', 'id');
    }
}
