<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\StoreDoctorRequest;
use App\Http\Requests\Api\UpdateDoctorRequest;
use App\Http\Resources\DoctorResource;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DoctorController extends BaseV1Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Doctor::query()
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->query('search') . '%';
                $q->where(fn($sub) => $sub
                    ->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('specialization', 'like', $term));
            })
            ->when($request->filled('specialization'), fn($q) => $q->where('specialization', $request->query('specialization')));

        $this->applySorting($query, $request, ['id', 'name', 'specialization', 'created_at']);

        return $this->paginated($query->paginate($this->perPage($request)), DoctorResource::class);
    }

    public function store(StoreDoctorRequest $request): JsonResponse
    {
        $data = $request->validated();
        $plainPassword = $data['password'] ?? Str::password(12);
        unset($data['password']);

        $doctor = DB::transaction(function () use ($data, $plainPassword) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($plainPassword),
            ]);
            $user->assignRole('Doctor');

            return Doctor::create($data + ['user_id' => $user->id]);
        });

        return $this->item(new DoctorResource($doctor), 'Doctor added successfully.', 201);
    }

    public function show(Doctor $doctor): JsonResponse
    {
        return $this->item(new DoctorResource($doctor));
    }

    public function update(UpdateDoctorRequest $request, Doctor $doctor): JsonResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($doctor, $data) {
            $doctor->update($data);
            $doctor->user?->update(['name' => $data['name'], 'email' => $data['email']]);
        });

        return $this->item(new DoctorResource($doctor->fresh()), 'Doctor updated successfully.');
    }

    public function destroy(Doctor $doctor): JsonResponse
    {
        DB::transaction(function () use ($doctor) {
            $doctor->user?->delete();
            $doctor->delete();
        });

        return response()->json(['status' => true, 'message' => 'Doctor deleted successfully.']);
    }
}
