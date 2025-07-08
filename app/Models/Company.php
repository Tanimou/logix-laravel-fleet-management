<?php
// filepath: /home/digidev/Bureau/logix_laravel/logixlaravel/app/Models/Company.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use App\Enums\VehicleCategoryEnum;
use App\Enums\ContractTypeEnum; // Added

class Company extends Model
{
    use HasFactory;

    protected $table = 'company';
    protected $primaryKey = 'id';
    public $incrementing = false; // ID is not auto-incrementing
    protected $keyType = 'string'; // ID is a string

    protected $fillable = [
        'id',
        'name',
        'rccm',
        'dfe',
        'address',
        'rccm_file',
        'dfe_file',
        'vehicle_category',
        'contract_type', // Added
        // Add any other fillable fields
    ];

    // Added: Cast vehicle_category to Enum
    protected $casts = [
        'vehicle_category' => VehicleCategoryEnum::class,
        'contract_type' => ContractTypeEnum::class, // Added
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
     * Get the company accounts for this company.
     */
    public function companyAccounts()
    {
        return $this->hasMany(CompanyAccount::class);
    }
}