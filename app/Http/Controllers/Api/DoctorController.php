<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreDoctorRequest;
use App\Http\Requests\Api\UpdateDoctorRequest;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DoctorController extends Controller
{
    public function index(): JsonResponse
    {
        $doctors = Doctor::latest()->get();

        return response()->json([
            'status' => true,
            'data' => $doctors,
        ]);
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

        return response()->json([
            'status' => true,
            'message' => 'Doctor added successfully.',
            'data' => $doctor,
        ], 201);
    }

    public function show(Doctor $doctor): JsonResponse
    {
        return response()->json([
            'status' => true,
            'data' => $doctor,
        ]);
    }

    public function update(UpdateDoctorRequest $request, Doctor $doctor): JsonResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($doctor, $data) {
            $doctor->update($data);

            if ($doctor->user) {
                $doctor->user->update([
                    'name' => $data['name'],
                    'email' => $data['email'],
                ]);
            }
        });

        return response()->json([
            'status' => true,
            'message' => 'Doctor updated successfully.',
            'data' => $doctor->fresh(),
        ]);
    }

    public function destroy(Doctor $doctor): JsonResponse
    {
        DB::transaction(function () use ($doctor) {
            if ($doctor->user) {
                $doctor->user->delete();
            }

            $doctor->delete();
        });

        return response()->json([
            'status' => true,
            'message' => 'Doctor deleted successfully.',
        ]);
    }
}
