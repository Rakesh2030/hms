<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\StoreBillingRequest;
use App\Http\Requests\Api\UpdateBillingRequest;
use App\Http\Resources\BillingResource;
use App\Models\Billing;
use App\Services\BillingCalculationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BillingController extends BaseV1Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Billing::with(['patient', 'items']);

        $query->when(
            $request->filled('payment_status'),
            fn($q) => $q->where(
                'payment_status',
                $request->query('payment_status')
            )
        );

        $query->when(
            $request->filled('patient_id'),
            fn($q) => $q->where('patient_id', $request->query('patient_id'))
        );

        $query->when(
            $request->filled('date_from'),
            fn($q) => $q->whereDate(
                'billing_date',
                '>=',
                $request->query('date_from')
            )
        );

        $query->when(
            $request->filled('date_to'),
            fn($q) => $q->whereDate(
                'billing_date',
                '<=',
                $request->query('date_to')
            )
        );

        $this->applySorting(
            $query,
            $request,
            ['id', 'amount', 'billing_date', 'created_at']
        );

        return $this->paginated(
            $query->paginate($this->perPage($request)),
            BillingResource::class
        );
    }

    public function store(StoreBillingRequest $request, BillingCalculationService $billingService): JsonResponse
    {
        $data = $request->validated();
        $data['invoice_number'] = $billingService->generateInvoiceNumber();
        if (($data['payment_status'] ?? 'unpaid') === 'paid') {
            $data['paid_at'] = now();
        }

        $billing = Billing::create($data);

        $billing->load(['patient', 'items']);

        return $this->item(
            new BillingResource($billing),
            'Bill added successfully.',
            201
        );
    }

    public function show(Billing $billing): JsonResponse
    {
        $billing->load(['patient', 'items']);

        return $this->item(new BillingResource($billing));
    }

    public function update(
        UpdateBillingRequest $request,
        Billing $billing
    ): JsonResponse {
        $billing->update($request->validated());

        $billing->load('patient');

        return $this->item(
            new BillingResource($billing),
            'Bill updated successfully.'
        );
    }

    public function destroy(Billing $billing): JsonResponse
    {
        $billing->delete();

        return response()->json([
            'status' => true,
            'message' => 'Bill deleted successfully.',
        ]);
    }
}
