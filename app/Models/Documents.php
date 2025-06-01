<?php

namespace App\Models;

class Documents extends BaseModel
{
    protected $table = 'documents';

    protected $fillable = [
        'company_account_id',
        'name',
        'type',
        'file_path',
        'uploaded_at',
    ];

    public function companyAccount()
    {
        return $this->belongsTo(CompanyAccount::class, 'company_account_id');
    }
}
