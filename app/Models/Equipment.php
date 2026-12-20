<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Equipment extends Model
{
    protected $table = 'equipments';

    protected $fillable = ['name', 'description', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function services()
    {
        return $this->belongsToMany(Service::class, 'service_equipments')
            ->withPivot('quantity_required')
            ->withTimestamps();
    }
}
