<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = [
        'name',
        'description',
        'price',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'price' => 'integer',
    ];

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function materials()
    {
        return $this->belongsToMany(Material::class, 'service_materials')
            ->withPivot('quantity_required')
            ->withTimestamps();
    }

    public function equipments()
    {
        return $this->belongsToMany(Equipment::class, 'service_equipments')
            ->withPivot('quantity_required')
            ->withTimestamps();
    }
}
