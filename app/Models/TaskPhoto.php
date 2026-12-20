<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaskPhoto extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'assignment_id',
        'photo_type',
        'file_path',
        'uploaded_at',
    ];

    protected $casts = [
        'uploaded_at' => 'datetime',
    ];

    public function assignment()
    {
        return $this->belongsTo(CleanerAssignment::class, 'assignment_id');
    }
}
