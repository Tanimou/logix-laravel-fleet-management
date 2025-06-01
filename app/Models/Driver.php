<?php

namespace App\Models;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable; 
class Driver extends Authenticatable implements AuditableContract
{
    use HasFactory, HasApiTokens;
    use Auditable;
    protected $table = 'driver';
    protected $primaryKey = 'id';  // Or whatever your PK is
    public $incrementing = false;    // If it’s not an auto-increment column
    protected $keyType = 'string';   // Updated to match the primary key type

    protected $fillable = [
        'company_account_id',
        'full_name',
        'cni_number',
        'pc_number',
        'email',
        'profile_picture',
        'pc_category',
        'pc_delivery_date',
        'pc_delivery_lieu',
        'pc_validity_duration',
        'cni_file',
        'address',
        'lat',
        'long',
        'pc_file',
        'username',
        'password_hash',
        'phone_number',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'lat'       => 'float',
        'long'      => 'float',
        'auditable_id' => 'string',
        'user_id'      => 'string',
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
    public function companyAccount()
    {
        return $this->belongsTo(CompanyAccount::class, 'company_account_id');
    }
    public function check_password(string $password): bool
    {
        return password_verify($password, $this->password_hash);
    }

    public function set_password(string $password): void
    {
        $this->password_hash = password_hash($password, PASSWORD_BCRYPT);
    }
}
