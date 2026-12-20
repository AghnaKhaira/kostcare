<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CleanerProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->cleaner->id,
            'name' => $this->cleaner->name,
            'email' => $this->email,
            'phone' => $this->cleaner->phone,
            'is_active' => $this->cleaner->is_active,
        ];
    }
}
