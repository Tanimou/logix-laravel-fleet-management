<?php

namespace App\Models;

use App\Enums\VehicleCategoryEnum; // Added
use Illuminate\Database\Eloquent\Builder; // Added
use Illuminate\Support\Str;

class VehicleBrand extends BaseModel
{
    protected $table = 'vehiclebrand';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'name',
        'description',
        'type_id',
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
     * Get the vehicle type for the brand.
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
