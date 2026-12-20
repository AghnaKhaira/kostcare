<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CleanerHonorariumResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order?->order_number,
            'service_name' => $this->order?->service?->name,
            'service_price' => $this->service_price,
            'cleaner_percentage' => $this->cleaner_percentage,
            'cleaner_amount' => $this->cleaner_amount,
            'company_amount' => $this->company_amount,
            'payment_status' => $this->payment_status,
            'paid_at' => $this->paid_at,
        ];
    }
}
