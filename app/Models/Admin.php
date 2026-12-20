<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Admin extends Authenticatable
{
    use HasApiTokens;
    use Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function cleanerAssignments()
    {
        return $this->hasMany(CleanerAssignment::class, 'assigned_by');
    }

    public function verifiedHonorariums()
    {
        return $this->hasMany(CleanerHonorarium::class, 'verified_by');
    }

    public function cleanerCompensationSettings()
    {
        return $this->hasMany(CleanerCompensationSetting::class, 'updated_by');
    }
}
