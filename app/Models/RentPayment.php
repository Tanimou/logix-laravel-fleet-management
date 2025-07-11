<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;

class RentPayment extends Model
{
    use HasFactory,Notifiable;
    protected $fillable = [
        'leasing_contract_id',
        'due_date',
        'amount_due',
        'amount_paid',
        'status',
        'notes',
        'attachments',
        'reminder_sent_at',
        'paid_at',
    ];
    
    protected $casts = [
        'due_date' => 'date',
        'amount_due' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'attachments' => 'array',
        'reminder_sent_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    /**
     * Boot function to handle model events
     */
    protected static function boot()
    {
        parent::boot();
        
        // Update status based on payment amount
        static::saving(function ($model) {
            if ($model->amount_paid >= $model->amount_due) {
                $model->status = 'paid';
                $model->paid_at = $model->paid_at ?? now();
            } elseif ($model->amount_paid > 0) {
                $model->status = 'partially_paid';
            } else {
                $model->status = 'unpaid';
            }
        });
    }

    /**
     * Get the balance remaining for this payment.
     */
    public function getBalanceRemainingAttribute()
    {
        return max(0, $this->amount_due - $this->amount_paid);
    }

    /**
     * Get the leasing contract that owns the payment.
     */
    public function leasingContract(): BelongsTo
    {
        return $this->belongsTo(LeasingContract::class, 'leasing_contract_id');
    }
}
