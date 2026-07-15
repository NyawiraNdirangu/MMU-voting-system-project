<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoginAttempt extends Model
{
    protected $fillable = [
        'reg_number', 'ip_address', 'device_type', 'was_successful', 'failure_reason',
    ];

    protected $casts = ['was_successful' => 'boolean'];
}
