<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskPhotoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'photo_type' => $this->photo_type,
            'uploaded_at' => $this->uploaded_at,
            'url' => route('api.cleaner.tasks.photos.show', [
                'assignment' => $this->assignment_id,
                'photo' => $this->id,
            ]),
        ];
    }
}
