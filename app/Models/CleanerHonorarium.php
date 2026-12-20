<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CleanerHonorarium extends Model
{
    protected $table = 'cleaner_honorariums';

    protected $fillable = [
        'order_id',
        'assignment_id',
        'cleaner_id',
        'service_price',
        'cleaner_percentage',
        'cleaner_amount',
        'company_amount',
        'payment_status',
        'paid_at',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'service_price' => 'integer',
        'cleaner_percentage' => 'integer',
        'cleaner_amount' => 'integer',
        'company_amount' => 'integer',
        'paid_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    public static function calculateShare(int $price, ?int $cleanerPercentage = null): array
    {
        $cleanerPercentage ??= CleanerCompensationSetting::current()->cleaner_percentage;
        $cleanerAmount = intdiv($price * $cleanerPercentage, 100);

        return [
            'cleaner_amount' => $cleanerAmount,
            'company_amount' => $price - $cleanerAmount,
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function cleaner()
    {
        return $this->belongsTo(Cleaner::class);
    }

    public function assignment()
    {
        return $this->belongsTo(CleanerAssignment::class, 'assignment_id');
    }

    public function verifier()
    {
        return $this->belongsTo(Admin::class, 'verified_by');
    }

    public function walletTransaction()
    {
        return $this->hasOne(WalletTransaction::class, 'honorarium_id');
    }
}
