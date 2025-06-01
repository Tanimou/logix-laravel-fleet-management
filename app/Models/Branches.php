<?php

namespace App\Models;

use Illuminate\Support\Str;

class Branches extends BaseModel
{
    protected $table = 'branches';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'name',
        'description',
    ];

    public function insurancePolicies()
    {
        return $this->hasMany(InsurancePolicy::class, 'branch');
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
