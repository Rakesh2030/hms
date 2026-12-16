<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\StorePrescriptionRequest;
use App\Http\Requests\Api\UpdatePrescriptionRequest;
use App\Http\Resources\PrescriptionResource;
use App\Models\Prescription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PrescriptionController extends BaseV1Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Prescription::class);

        $query = Prescription::with(['doctor', 'patient']);

        $user = $request->user();

        if ($user->hasRole('Doctor') && ! $user->hasRole('Admin')) {
            $doctorId = $user->doctor?->id;
            $query->where('doctor_id', $doctorId ?? 0);
        }

        $query->when(
            $request->filled('doctor_id'),
            fn($q) => $q->where('doctor_id', $request->query('doctor_id'))
        );

        $query->when(
            $request->filled('patient_id'),
            fn($q) => $q->where('patient_id', $request->query('patient_id'))
        );

        $query->when(
            $request->filled('date_from'),
            fn($q) => $q->whereDate('prescription_date', '>=', $request->query('date_from'))
        );

        $query->when(
            $request->filled('date_to'),
            fn($q) => $q->whereDate('prescription_date', '<=', $request->query('date_to'))
        );

        $query->when($request->filled('search'), function ($q) use ($request) {
            $term = '%' . $request->query('search') . '%';

            $q->where(function ($sub) use ($term) {
                $sub->whereHas('doctor', fn($d) => $d->where('name', 'like', $term))
                    ->orWhereHas('patient', fn($p) => $p->where('name', 'like', $term))
                    ->orWhere('medicines', 'like', $term);
            });
        });

        $this->applySorting(
            $query,
            $request,
            ['id', 'prescription_date', 'created_at']
        );

        return $this->paginated(
            $query->paginate($this->perPage($request)),
            PrescriptionResource::class
        );
    }

    public function store(StorePrescriptionRequest $request): JsonResponse
    {
        $data = $request->validated();

        $this->authorize(
            'create',
            [Prescription::class, (int) $data['doctor_id']]
        );

        $prescription = Prescription::create($data);
        $prescription->load(['doctor', 'patient']);

        return $this->item(
            new PrescriptionResource($prescription),
            'Prescription added successfully.',
            201
        );
    }

    public function show(Prescription $prescription): JsonResponse
    {
        $this->authorize('view', $prescription);

        $prescription->load(['doctor', 'patient']);

        return $this->item(new PrescriptionResource($prescription));
    }

    public function update(
        UpdatePrescriptionRequest $request,
        Prescription $prescription
    ): JsonResponse {
        $this->authorize('update', $prescription);

        $data = $request->validated();

        if (
            ! $request->user()->hasRole('Admin') &&
            (int) $data['doctor_id'] !== (int) $prescription->doctor_id
        ) {
            abort(403, 'You cannot reassign prescriptions to another doctor.');
        }

        $prescription->update($data);
        $prescription->load(['doctor', 'patient']);

        return $this->item(
            new PrescriptionResource($prescription),
            'Prescription updated successfully.'
        );
    }

    public function destroy(Prescription $prescription): JsonResponse
    {
        $this->authorize('delete', $prescription);

        $prescription->delete();

        return response()->json([
            'status' => true,
            'message' => 'Prescription deleted successfully.',
        ]);
    }
}
