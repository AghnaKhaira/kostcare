<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CleanerAgreementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'agreement_version' => $this->agreement_version,
            'cleaner_percentage' => $this->cleaner_percentage,
            'company_percentage' => $this->company_percentage,
            'agreement_accepted' => $this->agreement_accepted,
            'agreement_text' => $this->agreement_text,
            'accepted_at' => $this->accepted_at,
        ];
    }
}
