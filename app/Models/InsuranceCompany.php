<?php

namespace App\Models;
use Illuminate\Support\Str;

class InsuranceCompany extends BaseModel
{
    protected $table = 'insurancecompany';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'name',
        'external_id',
        'address',
        'phone_number',
        'insurance_type_id',
        'email',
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
}
