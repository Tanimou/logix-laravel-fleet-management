<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContractOption extends Model
{
    use HasFactory;

    protected $table = 'contractoptions';

    protected $fillable = [
        'name',
    ];
}
