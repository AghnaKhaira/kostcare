<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CleanerCompensationSetting extends Model
{
    protected $fillable = [
        'cleaner_percentage',
        'company_percentage',
        'agreement_version',
        'payment_cycle',
        'payment_day_of_week',
        'updated_by',
    ];

    protected $casts = [
        'cleaner_percentage' => 'integer',
        'company_percentage' => 'integer',
        'payment_day_of_week' => 'integer',
    ];

    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            ['cleaner_percentage' => 60, 'company_percentage' => 40, 'agreement_version' => '1.0', 'payment_cycle' => 'weekly', 'payment_day_of_week' => 1]
        );
    }
}
