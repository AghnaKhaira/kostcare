<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CleanerWallet extends Model
{
    protected $fillable = ['cleaner_id'];

    public function cleaner()
    {
        return $this->belongsTo(Cleaner::class);
    }

    public function transactions()
    {
        return $this->hasMany(WalletTransaction::class, 'wallet_id');
    }
}
