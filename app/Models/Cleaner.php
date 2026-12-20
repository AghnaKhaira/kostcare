<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cleaner extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'phone',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function assignments()
    {
        return $this->hasMany(CleanerAssignment::class);
    }

    public function honorariums()
    {
        return $this->hasMany(CleanerHonorarium::class);
    }

    public function issues()
    {
        return $this->hasMany(CleanerIssue::class);
    }

    public function agreements()
    {
        return $this->hasMany(CleanerAgreement::class);
    }

    public function wallet()
    {
        return $this->hasOne(CleanerWallet::class);
    }

    public function payoutAccounts()
    {
        return $this->hasMany(CleanerPayoutAccount::class);
    }

    public function withdrawalRequests()
    {
        return $this->hasMany(WithdrawalRequest::class);
    }
}
