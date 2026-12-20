<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    protected $fillable = ['name', 'description', 'unit', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function services()
    {
        return $this->belongsToMany(Service::class, 'service_materials')
            ->withPivot('quantity_required')
            ->withTimestamps();
    }
}
