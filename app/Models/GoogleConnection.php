<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoogleConnection extends Model
{
    protected $fillable = ['email', 'refresh_token'];

    // Encrypted with APP_KEY, so a database dump alone cannot be used to reach the Calendar.
    protected $casts = ['refresh_token' => 'encrypted'];
}
