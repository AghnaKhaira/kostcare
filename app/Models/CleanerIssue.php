<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CleanerIssue extends Model
{
    public const TYPES = [
        'pelanggan_tidak_di_lokasi',
        'pelanggan_tidak_dapat_dihubungi',
        'lokasi_tidak_dapat_diakses',
        'bahan_tidak_tersedia',
        'peralatan_rusak_atau_tidak_tersedia',
        'kondisi_lokasi_tidak_sesuai',
        'lainnya',
    ];

    public const STATUSES = [
        'pending',
        'reviewing',
        'waiting_customer',
        'rescheduled',
        'resolved',
        'rejected',
        'cancelled',
    ];

    protected $fillable = [
        'assignment_id',
        'cleaner_id',
        'issue_type',
        'description',
        'evidence_path',
        'status',
        'admin_response',
        'handled_by',
        'resolved_at',
    ];

    protected $casts = ['resolved_at' => 'datetime'];

    public function scopeForCleaner(Builder $query, Cleaner $cleaner): Builder
    {
        return $query->where('cleaner_id', $cleaner->getKey());
    }

    public function assignment()
    {
        return $this->belongsTo(CleanerAssignment::class, 'assignment_id');
    }

    public function cleaner()
    {
        return $this->belongsTo(Cleaner::class);
    }

    public function updates()
    {
        return $this->hasMany(CleanerIssueUpdate::class)->orderBy('created_at');
    }
}
