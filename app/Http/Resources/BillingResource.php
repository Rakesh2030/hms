<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BillingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'patient_id' => $this->patient_id,
            'invoice_number' => $this->invoice_number,
            'bed_allotment_id' => $this->bed_allotment_id,
            'amount' => (float) $this->amount,
            'payment_status' => $this->payment_status,
            'billing_date' => $this->billing_date,
            'notes' => $this->notes,
            'gateway' => $this->gateway,
            'transaction_id' => $this->transaction_id,
            'paid_at' => $this->paid_at?->toISOString(),

            'patient' => new PatientResource(
                $this->whenLoaded('patient')
            ),

            'items' => $this->whenLoaded('items'),

            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
