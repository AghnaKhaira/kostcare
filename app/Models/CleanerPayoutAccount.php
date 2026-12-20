<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CleanerPayoutAccount extends Model
{
    protected $fillable = [
        'cleaner_id',
        'account_type',
        'provider_name',
        'account_number',
        'account_holder_name',
        'is_primary',
    ];

    protected $hidden = ['account_number'];

    protected $casts = ['is_primary' => 'boolean'];

    public function cleaner()
    {
        return $this->belongsTo(Cleaner::class);
    }

    public function withdrawals()
    {
        return $this->hasMany(WithdrawalRequest::class, 'payout_account_id');
    }

    public function getMaskedAccountNumberAttribute(): string
    {
        $number = $this->account_number;
        $visible = min(4, strlen($number));

        return str_repeat('*', max(0, strlen($number) - $visible)).substr($number, -$visible);
    }
}
