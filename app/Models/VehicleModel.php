<?php

namespace App\Models;

use App\Enums\VehicleCategoryEnum; // Added
use Illuminate\Database\Eloquent\Builder; // Added
use Illuminate\Support\Str;

class VehicleModel extends BaseModel
{
    protected $table = 'vehiclemodel';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'name',
        'description',
        'brand_id',
        'type_id', // Retained as per existing structure, though it might become redundant if type is always derived via brand
        'category', // Added
    ];

    // Added: Cast category to Enum
    protected $casts = [
        'category' => VehicleCategoryEnum::class,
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
     * Get the brand of the vehicle model.
     */
    public function vehicleBrand()
    {
        return $this->belongsTo(VehicleBrand::class, 'brand_id');
    }

    /**
     * Get the type of the vehicle model.
     * Note: This assumes a direct link. If type is always through brand, this might need adjustment
     * or could be a shortcut. For now, keeping as per original structure.
     */
    public function vehicleType()
    {
        return $this->belongsTo(VehicleType::class, 'type_id');
    }

    // Added: Scope for category
    public function scopeCategory(Builder $query, VehicleCategoryEnum|string $category): Builder
    {
        $categoryValue = $category instanceof VehicleCategoryEnum ? $category->value : $category;
        return $query->where('category', $categoryValue);
    }
}
