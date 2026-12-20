<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CleanerTaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'assigned_at' => $this->assigned_at,
            'notes' => $this->notes,
            'order' => $this->whenLoaded('order', function () {
                return [
                    'id' => $this->order->id,
                    'order_number' => $this->order->order_number,
                    'customer_name' => $this->order->mahasiswa_name,
                    'customer_phone' => $this->order->mahasiswa_phone,
                    'customer_address' => $this->order->mahasiswa_address,
                    'booking_date' => $this->order->booking_date?->toDateString(),
                    'booking_time' => $this->order->booking_time,
                    'order_status' => $this->order->status,
                    'service' => $this->order->service?->name,
                    'notes' => $this->order->notes,
                    'aroma' => $this->order->aroma,
                ];
            }),
            'photos' => TaskPhotoResource::collection($this->whenLoaded('photos')),
            'status_history' => TaskStatusHistoryResource::collection($this->whenLoaded('statusHistory')),
            'checklist' => $this->whenLoaded('materialUsages', fn () => $this->materialUsages->map(fn ($usage) => [
                'id' => $usage->id,
                'type' => $usage->material_id ? 'material' : 'equipment',
                'name' => $usage->item_name_snapshot,
                'unit' => $usage->item_unit_snapshot,
                'quantity_required' => $usage->quantity_required,
                'quantity_prepared' => $usage->quantity_prepared,
                'status' => $usage->status,
                'notes' => $usage->notes,
            ])),
        ];
    }
}
