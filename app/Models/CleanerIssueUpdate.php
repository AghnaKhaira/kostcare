<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CleanerIssueUpdate extends Model
{
    public $timestamps = false;

    protected $fillable = ['cleaner_issue_id', 'admin_id', 'status', 'response', 'metadata', 'created_at'];

    protected $casts = ['created_at' => 'datetime', 'metadata' => 'array'];

    public function issue()
    {
        return $this->belongsTo(CleanerIssue::class, 'cleaner_issue_id');
    }
}
