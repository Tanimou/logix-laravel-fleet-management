<?php

namespace App\Models;
use Illuminate\Support\Str;

class ClaimSubmission extends BaseModel
{
    protected $table = 'claimsubmission';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'noticeNumber',
        'claim_notice_id',
        'insured',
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
    public function claimNotice()
    {
        return $this->belongsTo(ClaimNotice::class, 'claim_notice_id');
    }
}
