<?php

namespace App\Models;
use Illuminate\Support\Str;

class PackageModules extends BaseModel
{
    protected $table = 'packagemodules';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'package_id',
        'module_id',
    ];

    public function package()
    {
        return $this->belongsTo(Package::class, 'package_id');
    }

    public function module()
    {
        return $this->belongsTo(Module::class, 'module_id');
    }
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
}
