<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreBillingRequest;
use App\Http\Requests\Api\UpdateBillingRequest;
use App\Models\Billing;
use Illuminate\Http\JsonResponse;

class BillingController extends Controller
{
    public function index(): JsonResponse
    {
        $billings = Billing::with('patient')->latest()->get();

        return response()->json([
            'status' => true,
            'data' => $billings,
        ]);
    }

    public function store(StoreBillingRequest $request): JsonResponse
    {
        $data = $request->validated();

        $billing = Billing::create($data);

        return response()->json([
            'status' => true,
            'message' => 'Bill added successfully.',
            'data' => $billing,
        ], 201);
    }

    public function show(Billing $billing): JsonResponse
    {
        $billing->load('patient');

        return response()->json([
            'status' => true,
            'data' => $billing,
        ]);
    }

    public function update(
        UpdateBillingRequest $request,
        Billing $billing
    ): JsonResponse {

        $data = $request->validated();

        $billing->update($data);

        return response()->json([
            'status' => true,
            'message' => 'Bill updated successfully.',
            'data' => $billing->fresh(),
        ]);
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
