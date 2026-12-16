<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Billing;
use App\Models\Prescription;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class PdfExportController extends Controller
{
    public function billingInvoice(Billing $billing): Response
    {
        $this->authorize('view', $billing);
        $billing->load(['patient', 'items', 'bedAllotment.bed.room']);
        $settings = Cache::remember('app_settings', 3600, fn () => Setting::first());

        $pdf = Pdf::loadView('pdf.invoice', compact('billing', 'settings'));
        $filename = ($billing->invoice_number ?: 'invoice-' . $billing->id) . '.pdf';

        return $pdf->download($filename);
    }

    public function prescriptionSheet(Prescription $prescription): Response
    {
        $this->authorize('view', $prescription);
        $prescription->load(['doctor', 'patient']);
        $settings = Cache::remember('app_settings', 3600, fn () => Setting::first());

        $pdf = Pdf::loadView('pdf.prescription', compact('prescription', 'settings'));

        return $pdf->download("prescription-{$prescription->id}.pdf");
    }
}
