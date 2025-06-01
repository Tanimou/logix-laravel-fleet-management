<?php

namespace App\Models;

class Invoice extends BaseModel
{
    protected $table = 'invoices';

    protected $fillable = [
        'company_id',
        'subscription_id',
        'discount_rate',
        'discount_rate_per_vehicle',
        'discount_amount',
        'amount',
        'total_amount',
        'file_url',
        'status',
    ];

    /**
     * The company associated with this invoice.
     */
    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    /**
     * The subscription associated with this invoice.
     */
    public function subscription()
    {
        return $this->belongsTo(Subscription::class, 'subscription_id');
    }
}
