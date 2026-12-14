<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanySetting extends Model
{
    use HasEncryptedId;

    protected $fillable = [
        'name',
        'legal_name',
        'nif',
        'stat',
        'rcs',
        'address',
        'city',
        'phone',
        'email',
        'website',
        'logo',
        'currency',
        'timezone',
    ];
}
