<?php

namespace App\Http\Resources;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CleanerIssueResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'assignment_id' => $this->assignment_id,
            'order_number' => $this->assignment?->order?->order_number,
            'issue_type' => $this->issue_type,
            'description' => $this->description,
            'evidence_url' => $this->evidence_path
                ? route($request->user() instanceof Admin
                    ? 'api.admin.cleaner.issues.evidence'
                    : 'api.cleaner.issues.evidence', $this->id)
                : null,
            'status' => $this->status,
            'admin_response' => $this->admin_response,
            'resolved_at' => $this->resolved_at,
            'created_at' => $this->created_at,
            'updates' => $this->whenLoaded('updates', fn () => $this->updates->map(fn ($update) => [
                'status' => $update->status,
                'response' => $update->response,
                'metadata' => $update->metadata,
                'created_at' => $update->created_at,
            ])),
        ];
    }
}
