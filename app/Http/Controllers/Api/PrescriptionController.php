<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StorePrescriptionRequest;
use App\Http\Requests\Api\UpdatePrescriptionRequest;
use App\Models\Prescription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PrescriptionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        // Check permission to view prescriptions.
        $this->authorize('viewAny', Prescription::class);

        $query = Prescription::with('doctor', 'patient')->latest();

        $user = $request->user();

        // Doctors can only see their own prescriptions.
        if ($user->hasRole('Doctor') && ! $user->hasRole('Admin')) {

            $doctorId = $user->doctor?->id;

            $query->where('doctor_id', $doctorId ?? 0);
        }

        return response()->json([
            'status' => true,
            'data' => $query->get(),
        ]);
    }

    public function store(StorePrescriptionRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Check permission to create prescription.
        $this->authorize('create', [
            Prescription::class,
            (int) $data['doctor_id']
        ]);

        $prescription = Prescription::create($data);

        return response()->json([
            'status' => true,
            'message' => 'Prescription added successfully.',
            'data' => $prescription,
        ], 201);
    }

    public function show(Prescription $prescription): JsonResponse
    {
        // Check permission to view this prescription.
        $this->authorize('view', $prescription);

        $prescription->load('doctor', 'patient');

        return response()->json([
            'status' => true,
            'data' => $prescription,
        ]);
    }

    public function update(
        UpdatePrescriptionRequest $request,
        Prescription $prescription
    ): JsonResponse {

        // Check permission to update this prescription.
        $this->authorize('update', $prescription);

        $data = $request->validated();

        // Prevent Doctor from reassigning prescription to another Doctor.
        if (
            ! $request->user()->hasRole('Admin') &&
            (int) $data['doctor_id'] !== (int) $prescription->doctor_id
        ) {
            abort(403, 'You cannot reassign prescriptions to another doctor.');
        }

        $prescription->update($data);

        return response()->json([
            'status' => true,
            'message' => 'Prescription updated successfully.',
            'data' => $prescription->fresh(),
        ]);
    }

    public function destroy(Prescription $prescription): JsonResponse
    {
        // Check permission to delete this prescription.
        $this->authorize('delete', $prescription);

        $prescription->delete();

        return response()->json([
            'status' => true,
            'message' => 'Prescription deleted successfully.',
        ]);
    }
}
