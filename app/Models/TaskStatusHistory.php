<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaskStatusHistory extends Model
{
    protected $table = 'task_status_history';

    public $timestamps = false;

    protected $fillable = [
        'assignment_id',
        'status',
        'changed_at',
        'notes',
    ];

    protected $casts = [
        'changed_at' => 'datetime',
    ];

    public function assignment()
    {
        return $this->belongsTo(CleanerAssignment::class, 'assignment_id');
    }
}
