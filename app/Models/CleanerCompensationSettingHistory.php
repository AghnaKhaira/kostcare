<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CleanerCompensationSettingHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'cleaner_percentage',
        'company_percentage',
        'agreement_version',
        'payment_cycle',
        'payment_day_of_week',
        'changed_by',
        'created_at',
    ];

    protected $casts = [
        'cleaner_percentage' => 'integer',
        'company_percentage' => 'integer',
        'payment_day_of_week' => 'integer',
        'created_at' => 'datetime',
    ];
}
