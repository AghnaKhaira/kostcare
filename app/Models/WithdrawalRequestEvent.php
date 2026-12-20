<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WithdrawalRequestEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'withdrawal_request_id',
        'admin_id',
        'old_status',
        'new_status',
        'note',
        'created_at',
    ];

    protected $casts = ['created_at' => 'datetime'];
}
