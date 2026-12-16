<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\StorePatientRequest;
use App\Http\Requests\Api\UpdatePatientRequest;
use App\Http\Resources\PatientResource;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PatientController extends BaseV1Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Patient::query();

        $query->when($request->filled('search'), function ($q) use ($request) {
            $term = '%' . $request->query('search') . '%';

            $q->where(function ($sub) use ($term) {
                $sub->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term);
            });
        });

        $query->when(
            $request->filled('blood_group'),
            fn($q) => $q->where('blood_group', $request->query('blood_group'))
        );

        $query->when(
            $request->filled('gender'),
            fn($q) => $q->where('gender', $request->query('gender'))
        );

        $this->applySorting(
            $query,
            $request,
            ['id', 'name', 'age', 'created_at']
        );

        return $this->paginated(
            $query->paginate($this->perPage($request)),
            PatientResource::class
        );
    }

    public function store(StorePatientRequest $request): JsonResponse
    {
        $data = $request->validated();

        $plainPassword = $data['password'] ?? Str::password(12);
        unset($data['password']);

        $patient = DB::transaction(function () use ($data, $plainPassword) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($plainPassword),
            ]);

            $user->assignRole('Patient');

            return Patient::create(
                $data + ['user_id' => $user->id]
            );
        });

        return $this->item(
            new PatientResource($patient),
            'Patient added successfully.',
            201
        );
    }

    public function show(Patient $patient): JsonResponse
    {
        return $this->item(new PatientResource($patient));
    }

    public function update(
        UpdatePatientRequest $request,
        Patient $patient
    ): JsonResponse {
        $data = $request->validated();

        DB::transaction(function () use ($patient, $data) {
            $patient->update($data);

            $patient->user?->update([
                'name' => $data['name'],
                'email' => $data['email'],
            ]);
        });

        return $this->item(
            new PatientResource($patient->fresh()),
            'Patient updated successfully.'
        );
    }

    public function destroy(Patient $patient): JsonResponse
    {
        DB::transaction(function () use ($patient) {
            $patient->user?->delete();
            $patient->delete();
        });

        return response()->json([
            'status' => true,
            'message' => 'Patient deleted successfully.',
        ]);
    }
}
