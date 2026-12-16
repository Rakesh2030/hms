<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreBedAllotmentRequest;
use App\Http\Requests\Api\UpdateBedAllotmentRequest;
use App\Models\Bed;
use App\Models\BedAllotment;
use App\Services\BillingCalculationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BedAllotmentController extends Controller
{
    public function index(): JsonResponse
    {
        $bedAllotments = BedAllotment::with('bed.room', 'patient')->latest()->get();

        return response()->json([
            'status' => true,
            'data' => $bedAllotments,
        ]);
    }

    public function store(StoreBedAllotmentRequest $request): JsonResponse
    {
        $data = $request->validated();

        $bedAllotment = DB::transaction(function () use ($data) {
            $bed = Bed::whereKey($data['bed_id'])->lockForUpdate()->firstOrFail();

            if ($bed->status !== 'available') {
                throw ValidationException::withMessages([
                    'bed_id' => ['Selected bed is currently occupied.'],
                ]);
            }

            $bedAllotment = BedAllotment::create([
                'bed_id' => $data['bed_id'],
                'patient_id' => $data['patient_id'],
                'allotment_date' => $data['allotment_date'],
                'discharge_date' => $data['discharge_date'] ?? null,
                'status' => 'admitted',
            ]);

            $bed->update(['status' => 'occupied']);

            return $bedAllotment;
        });

        return response()->json([
            'status' => true,
            'message' => 'Bed allotted successfully.',
            'data' => $bedAllotment,
        ], 201);
    }

    public function show(BedAllotment $bedAllotment): JsonResponse
    {
        $bedAllotment->load('bed.room', 'patient');

        return response()->json([
            'status' => true,
            'data' => $bedAllotment,
        ]);
    }

    public function update(UpdateBedAllotmentRequest $request, BedAllotment $bedAllotment, BillingCalculationService $billingService): JsonResponse
    {
        $data = $request->validated();

        if ($data['status'] === 'discharged' && empty($data['discharge_date'])) {
            $data['discharge_date'] = now()->toDateString();
        }

        DB::transaction(function () use ($bedAllotment, $data, $billingService) {
            $isChangingBed = (int) $bedAllotment->bed_id !== (int) $data['bed_id'];

            if ($isChangingBed) {
                $newBed = Bed::whereKey($data['bed_id'])->lockForUpdate()->firstOrFail();

                if ($data['status'] !== 'discharged' && $newBed->status !== 'available') {
                    throw ValidationException::withMessages([
                        'bed_id' => ['Target bed is currently occupied.'],
                    ]);
                }

                if ($oldBed = Bed::whereKey($bedAllotment->bed_id)->lockForUpdate()->first()) {
                    $oldBed->update(['status' => 'available']);
                }
            } else {
                $newBed = Bed::whereKey($data['bed_id'])->lockForUpdate()->first();
            }

            $bedAllotment->update($data);

            if ($newBed) {
                $newBed->update([
                    'status' => $data['status'] === 'discharged' ? 'available' : 'occupied',
                ]);
            }

            if ($data['status'] === 'discharged') {
                $billingService->generateFromBedAllotment($bedAllotment->fresh());
            }
        });

        return response()->json([
            'status' => true,
            'message' => 'Bed allotment updated successfully.',
            'data' => $bedAllotment->fresh(),
        ]);
    }

    public function destroy(BedAllotment $bedAllotment): JsonResponse
    {
        DB::transaction(function () use ($bedAllotment) {
            if ($bed = Bed::whereKey($bedAllotment->bed_id)->lockForUpdate()->first()) {
                $bed->update(['status' => 'available']);
            }

            $bedAllotment->delete();
        });

        return response()->json([
            'status' => true,
            'message' => 'Bed allotment deleted successfully.',
        ]);
    }
}
