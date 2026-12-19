<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'order_number',
        'service_id',
        'user_id',
        'customer_name',
        'customer_phone',
        'customer_address',
        'booking_date',
        'booking_time',
        'status',
        'notes',
        'aroma',
        'points_awarded',
        'is_free',
    ];

    protected $casts = [
        'booking_date' => 'date',
    ];

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
