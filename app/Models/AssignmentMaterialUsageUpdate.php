<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssignmentMaterialUsageUpdate extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'usage_id',
        'cleaner_id',
        'admin_id',
        'status',
        'quantity_prepared',
        'note',
        'created_at',
    ];

    protected $casts = [
        'quantity_prepared' => 'integer',
        'created_at' => 'datetime',
    ];

    public function usage()
    {
        return $this->belongsTo(AssignmentMaterialUsage::class, 'usage_id');
    }
}
