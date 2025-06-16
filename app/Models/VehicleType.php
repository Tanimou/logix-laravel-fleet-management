<?php

namespace App\Models;

use App\Enums\VehicleCategoryEnum; // Added
use Illuminate\Database\Eloquent\Builder; // Added
use Illuminate\Support\Str;

class VehicleType extends BaseModel
{
    protected $table = 'vehicletype';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'name',
        'description',
        'category', // Added
    ];

    // Added: Cast category to Enum
    protected $casts = [
        'category' => VehicleCategoryEnum::class,
    ];

    // Added: Scope for category
    public function scopeCategory(Builder $query, VehicleCategoryEnum|string $category): Builder
    {
        $categoryValue = $category instanceof VehicleCategoryEnum ? $category->value : $category;
        return $query->where('category', $categoryValue);
    }
        protected static function boot()
    {
        parent::boot();
        
        // Generate a UUID before creating a new record
        static::creating(function ($model) {
            $model->id = (string) Str::uuid();
        });
    }
}
