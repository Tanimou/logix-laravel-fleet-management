<?php

namespace App\Models;
use Illuminate\Support\Str;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable; 
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Notification extends BaseModel implements AuditableContract
{
    use HasFactory;
    use Auditable;
    protected $table = 'notification';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'company_account_id',
        'title',
        'message',
        'recipient_id',
        'updated_at',
        'category',
        'notif_type',
        'target',
        'body',
        'is_read',
        'is_triggered',
    ];

    protected $casts = [
        'is_read'      => 'boolean',
        'is_triggered' => 'boolean',
        'auditable_id' => 'string',
        'user_id'      => 'string',
    ];

    public function companyAccount()
    {
        return $this->belongsTo(CompanyAccount::class, 'company_account_id');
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
