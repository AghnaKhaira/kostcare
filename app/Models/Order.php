<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'order_number',
        'service_id',
        'user_id',
        'mahasiswa_name',
        'mahasiswa_phone',
        'mahasiswa_address',
        'booking_date',
        'booking_time',
        'status',
        'notes',
        'aroma',
        'points_awarded',
        'is_free',
        'service_price_snapshot',
        'cleaner_percentage_snapshot',
        'company_percentage_snapshot',
        'guest_access_token_hash',
    ];

    protected $hidden = [
        'guest_access_token_hash',
    ];

    protected $casts = [
        'booking_date' => 'date',
        'points_awarded' => 'boolean',
        'is_free' => 'boolean',
        'service_price_snapshot' => 'integer',
        'cleaner_percentage_snapshot' => 'integer',
        'company_percentage_snapshot' => 'integer',
    ];

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function cleanerAssignments()
    {
        return $this->hasMany(CleanerAssignment::class);
    }

    public function cleanerHonorariums()
    {
        return $this->hasMany(CleanerHonorarium::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return [
            'pending' => 'Menunggu verifikasi',
            'perlu_dijadwalkan_ulang' => 'Perlu penjadwalan ulang',
            'dikonfirmasi' => 'Terverifikasi',
            'dikerjakan' => 'Sedang berjalan',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
        ][$this->status] ?? $this->status;
    }

    public function review()
    {
        return $this->hasOne(Review::class);
    }
}
