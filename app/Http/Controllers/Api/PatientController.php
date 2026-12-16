<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StorePatientRequest;
use App\Http\Requests\Api\UpdatePatientRequest;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PatientController extends Controller
{
    public function index(): JsonResponse
    {
        $patients = Patient::latest()->get();

        return response()->json([
            'status' => true,
            'data' => $patients,
        ]);
    }

    public function store(StorePatientRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Generate random password if not provided.
        $plainPassword = $data['password'] ?? Str::password(12);

        unset($data['password']);

        $patient = DB::transaction(function () use ($data, $plainPassword) {

            // Create user account.
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($plainPassword),
            ]);

            // Assign Patient role.
            $user->assignRole('Patient');

            // Create patient record.
            return Patient::create(
                $data + ['user_id' => $user->id]
            );
        });

        return response()->json([
            'status' => true,
            'message' => 'Patient added successfully.',
            'data' => $patient,
        ], 201);
    }

    public function show(Patient $patient): JsonResponse
    {
        return response()->json([
            'status' => true,
            'data' => $patient,
        ]);
    }

    public function update(
        UpdatePatientRequest $request,
        Patient $patient
    ): JsonResponse {
        $data = $request->validated();

        DB::transaction(function () use ($patient, $data) {

            $patient->update($data);

            // Update associated user account.
            if ($patient->user) {
                $patient->user->update([
                    'name' => $data['name'],
                    'email' => $data['email'],
                ]);
            }
        });

        return response()->json([
            'status' => true,
            'message' => 'Patient updated successfully.',
            'data' => $patient->fresh(),
        ]);
    }

    public function destroy(Patient $patient): JsonResponse
    {
        DB::transaction(function () use ($patient) {

            // Delete associated user account.
            if ($patient->user) {
                $patient->user->delete();
            }

            // Delete patient record.
            $patient->delete();
        });

        return response()->json([
            'status' => true,
            'message' => 'Patient deleted successfully.',
        ]);
    }
}
