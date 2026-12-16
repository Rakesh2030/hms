<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreAppointmentRequest;
use App\Http\Requests\Api\UpdateAppointmentRequest;
use App\Models\Appointment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Appointment::class);

        $query = Appointment::with('doctor', 'patient')->latest();

        $user = $request->user();
        if ($user->hasRole('Doctor') && ! $user->hasRole('Admin')) {
            $doctorId = $user->doctor?->id;
            $query->where('doctor_id', $doctorId ?? 0);
        }

        return response()->json([
            'status' => true,
            'data' => $query->get(),
        ]);
    }

    public function store(StoreAppointmentRequest $request): JsonResponse
    {
        $data = $request->validated();
        $this->authorize('create', [Appointment::class, (int) $data['doctor_id']]);

        $this->ensureNoSlotConflict(
            (int) $data['doctor_id'],
            $data['appointment_date'],
            $data['appointment_time'] ?? null
        );

        $appointment = Appointment::create($data);

        return response()->json([
            'status' => true,
            'message' => 'Appointment added successfully.',
            'data' => $appointment,
        ], 201);
    }

    public function show(Appointment $appointment): JsonResponse
    {
        $this->authorize('view', $appointment);
        $appointment->load('doctor', 'patient');

        return response()->json([
            'status' => true,
            'data' => $appointment,
        ]);
    }

    public function update(UpdateAppointmentRequest $request, Appointment $appointment): JsonResponse
    {
        $this->authorize('update', $appointment);
        $data = $request->validated();

        if (! $request->user()->hasRole('Admin') && (int) $data['doctor_id'] !== $appointment->doctor_id) {
            abort(403, 'You cannot reassign appointments to another doctor.');
        }

        $this->ensureNoSlotConflict(
            (int) $data['doctor_id'],
            $data['appointment_date'],
            $data['appointment_time'] ?? null,
            $appointment->id
        );

        $appointment->update($data);

        return response()->json([
            'status' => true,
            'message' => 'Appointment updated successfully.',
            'data' => $appointment->fresh(),
        ]);
    }

    public function destroy(Appointment $appointment): JsonResponse
    {
        $this->authorize('delete', $appointment);
        $appointment->delete();

        return response()->json([
            'status' => true,
            'message' => 'Appointment deleted successfully.',
        ]);
    }

    private function ensureNoSlotConflict(int $doctorId, string $date, ?string $time, ?int $ignoreId = null): void
    {
        if (! $time) {
            return;
        }

        $conflict = Appointment::where('doctor_id', $doctorId)
            ->whereDate('appointment_date', $date)
            ->where('appointment_time', $time)
            ->where('status', '!=', 'cancelled')
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($conflict) {
            throw ValidationException::withMessages([
                'appointment_time' => ['This doctor already has an appointment at the selected date and time.'],
            ]);
        }
    }
}
