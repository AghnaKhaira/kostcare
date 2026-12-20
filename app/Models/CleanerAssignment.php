<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CleanerAssignment extends Model
{
    protected $fillable = [
        'order_id',
        'cleaner_id',
        'assigned_by',
        'assigned_at',
        'status',
        'notes',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
    ];

    public function getStatusLabelAttribute(): string
    {
        return [
            'assigned' => 'Diterima',
            'menunggu' => 'Diterima',
            'dikerjakan' => 'Sedang dikerjakan',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
        ][$this->status] ?? $this->status;
    }

    public function scopeForCleaner(Builder $query, Cleaner $cleaner): Builder
    {
        return $query->where('cleaner_id', $cleaner->getKey());
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function cleaner()
    {
        return $this->belongsTo(Cleaner::class);
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'assigned_by');
    }

    public function statusHistory()
    {
        return $this->hasMany(TaskStatusHistory::class, 'assignment_id');
    }

    public function photos()
    {
        return $this->hasMany(TaskPhoto::class, 'assignment_id');
    }

    public function issues()
    {
        return $this->hasMany(CleanerIssue::class, 'assignment_id');
    }

    public function materialUsages()
    {
        return $this->hasMany(AssignmentMaterialUsage::class, 'assignment_id');
    }

    public function honorarium()
    {
        return $this->hasOne(CleanerHonorarium::class, 'assignment_id');
    }
}
