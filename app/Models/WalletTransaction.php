<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WalletTransaction extends Model
{
    protected $fillable = [
        'wallet_id',
        'honorarium_id',
        'withdrawal_request_id',
        'transaction_type',
        'amount',
        'description',
        'status',
        'available_at',
    ];

    protected $casts = [
        'amount' => 'integer',
        'available_at' => 'datetime',
    ];

    public function wallet()
    {
        return $this->belongsTo(CleanerWallet::class, 'wallet_id');
    }

    public function honorarium()
    {
        return $this->belongsTo(CleanerHonorarium::class);
    }

    public function withdrawalRequest()
    {
        return $this->belongsTo(WithdrawalRequest::class);
    }
}
