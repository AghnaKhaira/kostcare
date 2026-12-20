<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $price = $this->price;
        $cleanerPercentage = $this->cleaner_percentage ?? 60;
        $cleanerAmount = intdiv($price * $cleanerPercentage, 100);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'service_price' => $price,
            'cleaner_percentage' => $cleanerPercentage,
            'cleaner_estimated_honor' => $cleanerAmount,
            'company_percentage' => 100 - $cleanerPercentage,
            'company_amount' => $price - $cleanerAmount,
            'materials' => $this->whenLoaded('materials', fn () => $this->materials->map(fn ($material) => [
                'id' => $material->id,
                'name' => $material->name,
                'unit' => $material->unit,
                'quantity_required' => $material->pivot->quantity_required,
            ])),
            'equipments' => $this->whenLoaded('equipments', fn () => $this->equipments->map(fn ($equipment) => [
                'id' => $equipment->id,
                'name' => $equipment->name,
                'quantity_required' => $equipment->pivot->quantity_required,
            ])),
        ];
    }
}
