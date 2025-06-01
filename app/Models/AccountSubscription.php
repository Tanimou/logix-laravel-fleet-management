<?php

namespace App\Models;
use Illuminate\Support\Str;

class AccountSubscription extends BaseModel
{
    protected $table = 'accountsubscriptions';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'company_account_id',
        'package_id',
        'status',
        'start_date',
        'subscription_id',
        'end_date',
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
    protected $dates = [
        'start_date',
        'end_date',
    ];

    public function companyAccount()
    {
        return $this->belongsTo(CompanyAccount::class, 'company_account_id');
    }

    public function package()
    {
        return $this->belongsTo(Package::class, 'package_id');
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class, 'subscription_id');
    }
}
