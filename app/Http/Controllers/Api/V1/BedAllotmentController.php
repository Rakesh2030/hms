<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\StoreBedAllotmentRequest;
use App\Http\Requests\Api\UpdateBedAllotmentRequest;
use App\Http\Resources\BedAllotmentResource;
use App\Http\Resources\BillingResource;
use App\Models\Bed;
use App\Models\BedAllotment;
use App\Services\BillingCalculationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BedAllotmentController extends BaseV1Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = BedAllotment::with(['bed.room', 'patient']);

        $query->when(
            $request->filled('status'),
            fn($q) => $q->where('status', $request->query('status'))
        );

        $query->when(
            $request->filled('patient_id'),
            fn($q) => $q->where('patient_id', $request->query('patient_id'))
        );

        $query->when(
            $request->filled('bed_id'),
            fn($q) => $q->where('bed_id', $request->query('bed_id'))
        );

        $this->applySorting(
            $query,
            $request,
            ['id', 'created_at']
        );

        return $this->paginated(
            $query->paginate($this->perPage($request)),
            BedAllotmentResource::class
        );
    }

    public function store(StoreBedAllotmentRequest $request): JsonResponse
    {
        $data = $request->validated();

        $allotment = DB::transaction(function () use ($data) {

            $bed = Bed::whereKey($data['bed_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($bed->status !== 'available') {
                throw ValidationException::withMessages([
                    'bed_id' => ['This bed is not available.'],
                ]);
            }

            $allotment = BedAllotment::create([
                'bed_id' => $data['bed_id'],
                'patient_id' => $data['patient_id'],
                'allotment_date' => $data['allotment_date'],
                'discharge_date' => $data['discharge_date'] ?? null,
                'status' => 'admitted',
            ]);

            $bed->update(['status' => 'occupied']);

            return $allotment;
        });

        $allotment->load(['bed.room', 'patient']);

        return $this->item(
            new BedAllotmentResource($allotment),
            'Bed allotted successfully.',
            201
        );
    }

    public function show(BedAllotment $bedAllotment): JsonResponse
    {
        $bedAllotment->load(['bed.room', 'patient']);

        return $this->item(
            new BedAllotmentResource($bedAllotment)
        );
    }

    public function update(
        UpdateBedAllotmentRequest $request,
        BedAllotment $bedAllotment,
        BillingCalculationService $billingService
    ): JsonResponse {
        $data = $request->validated();

        if ($data['status'] === 'discharged' && empty($data['discharge_date'])) {
            $data['discharge_date'] = now()->toDateString();
        }

        $generatedBilling = DB::transaction(function () use ($data, $bedAllotment, $billingService) {

            $isChangingBed = (int) $bedAllotment->bed_id !== (int) $data['bed_id'];

            if ($isChangingBed) {
                $newBed = Bed::whereKey($data['bed_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($data['status'] !== 'discharged' && $newBed->status !== 'available') {
                    throw ValidationException::withMessages([
                        'bed_id' => ['This bed is not available.'],
                    ]);
                }

                if ($oldBed = Bed::whereKey($bedAllotment->bed_id)->lockForUpdate()->first()) {
                    $oldBed->update(['status' => 'available']);
                }
            } else {
                $newBed = Bed::whereKey($data['bed_id'])
                    ->lockForUpdate()
                    ->first();
            }

            $bedAllotment->update($data);

            if ($newBed) {
                $newBed->update([
                    'status' => $data['status'] === 'discharged' ? 'available' : 'occupied',
                ]);
            }

            if ($data['status'] === 'discharged') {
                return $billingService->generateFromBedAllotment($bedAllotment->fresh());
            }

            return null;
        });

        $bedAllotment->load(['bed.room', 'patient', 'billing.items']);

        return response()->json([
            'status' => true,
            'message' => 'Bed allotment updated successfully.',
            'data' => new BedAllotmentResource($bedAllotment),
            'generated_billing' => $generatedBilling ? new BillingResource($generatedBilling) : null,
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
