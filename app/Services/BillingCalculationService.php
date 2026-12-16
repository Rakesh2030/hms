<?php

namespace App\Services;

use App\Models\BedAllotment;
use App\Models\Billing;
use App\Models\InvoiceItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BillingCalculationService
{
    public function generateFromBedAllotment(BedAllotment $allotment): Billing
    {
        return DB::transaction(function () use ($allotment) {
            if ($existing = Billing::where('bed_allotment_id', $allotment->id)->lockForUpdate()->first()) {
                return $existing->load(['patient', 'items']);
            }

            $allotment->loadMissing('bed.room');

            $admittedAt = Carbon::parse($allotment->allotment_date)->startOfDay();
            $dischargedAt = Carbon::parse($allotment->discharge_date ?? now()->toDateString())->startOfDay();
            $stayDays = max(1, (int) $admittedAt->diffInDays($dischargedAt));

            $room = $allotment->bed?->room;
            $dailyRate = (float) ($room?->price_per_day ?? 0);
            $roomTotal = round($stayDays * $dailyRate, 2);

            $billing = Billing::create([
                'invoice_number' => $this->generateInvoiceNumber(),
                'patient_id' => $allotment->patient_id,
                'bed_allotment_id' => $allotment->id,
                'amount' => $roomTotal,
                'payment_status' => 'unpaid',
                'billing_date' => $dischargedAt->toDateString(),
                'notes' => "Auto-generated discharge invoice for {$stayDays} day(s) in Room " . ($room?->room_number ?? 'N/A'),
            ]);

            InvoiceItem::create([
                'billing_id' => $billing->id,
                'description' => sprintf(
                    'Bed %s - Room %s (%s) × %d day(s)',
                    $allotment->bed?->bed_number ?? 'N/A',
                    $room?->room_number ?? 'N/A',
                    $room?->room_type ?? 'Ward',
                    $stayDays
                ),
                'quantity' => $stayDays,
                'unit_price' => $dailyRate,
                'total_price' => $roomTotal,
            ]);

            return $billing->load(['patient', 'items']);
        });
    }

    public function generateInvoiceNumber(): string
    {
        return 'INV-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
    }
}
