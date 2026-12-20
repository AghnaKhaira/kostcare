<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WithdrawalRequest extends Model
{
    protected $fillable = [
        'cleaner_id',
        'payout_account_id',
        'amount',
        'status',
        'admin_note',
        'processed_at',
    ];

    protected $casts = [
        'amount' => 'integer',
        'processed_at' => 'datetime',
    ];

    public function cleaner()
    {
        return $this->belongsTo(Cleaner::class);
    }

    public function payoutAccount()
    {
        return $this->belongsTo(CleanerPayoutAccount::class, 'payout_account_id');
    }

    public function events()
    {
        return $this->hasMany(WithdrawalRequestEvent::class)->orderBy('created_at');
    }
}
