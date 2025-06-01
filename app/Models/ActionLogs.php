<?php

namespace App\Models;
use Illuminate\Support\Str;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable; 
class ActionLogs extends BaseModel implements AuditableContract
{
    use Auditable;
    protected $table = 'actionlogs';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type
    public $timestamps = false;      // Disable timestamps to fix the error

    protected $fillable = [
        'user_id',
        'action_type',
        'company_account_id',
        'description',
        'resource_id',
        'resource_type',
        'changes',
        'timestamp',
    ];

    protected $casts = [
        'changes' => 'array',
        'auditable_id' => 'string',
        'user_id'      => 'string',

    ];
    
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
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
        });
    }
    public function companyAccount()
    {
        return $this->belongsTo(CompanyAccount::class, 'company_account_id');
    }
}
