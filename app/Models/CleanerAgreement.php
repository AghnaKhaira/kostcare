<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CleanerAgreement extends Model
{
    protected $fillable = [
        'cleaner_id',
        'agreement_version',
        'cleaner_percentage',
        'company_percentage',
        'agreement_accepted',
        'agreement_text',
        'accepted_at',
    ];

    protected $casts = [
        'agreement_accepted' => 'boolean',
        'accepted_at' => 'datetime',
        'cleaner_percentage' => 'integer',
        'company_percentage' => 'integer',
    ];

    public function cleaner()
    {
        return $this->belongsTo(Cleaner::class);
    }
}
