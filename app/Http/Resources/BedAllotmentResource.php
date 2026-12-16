<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BedAllotmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'bed_id' => $this->bed_id,
            'patient_id' => $this->patient_id,
            'allotment_date' => $this->allotment_date,
            'discharge_date' => $this->discharge_date,
            'status' => $this->status,
            'bed' => new BedResource($this->whenLoaded('bed')),
            'patient' => new PatientResource($this->whenLoaded('patient')),
            'billing' => new BillingResource($this->whenLoaded('billing')),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
