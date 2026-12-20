<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssignmentMaterialUsage extends Model
{
    protected $fillable = [
        'assignment_id',
        'material_id',
        'equipment_id',
        'item_name_snapshot',
        'item_unit_snapshot',
        'quantity_required',
        'quantity_prepared',
        'status',
        'notes',
        'admin_response',
        'reviewed_by',
        'reviewed_at',
        'checked_at',
    ];

    protected $casts = [
        'quantity_required' => 'integer',
        'quantity_prepared' => 'integer',
        'checked_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function assignment()
    {
        return $this->belongsTo(CleanerAssignment::class, 'assignment_id');
    }

    public function material()
    {
        return $this->belongsTo(Material::class);
    }

    public function equipment()
    {
        return $this->belongsTo(Equipment::class);
    }

    public function updates()
    {
        return $this->hasMany(AssignmentMaterialUsageUpdate::class, 'usage_id')->orderBy('created_at');
    }
}
