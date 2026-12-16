<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\StoreAppointmentRequest;
use App\Http\Requests\Api\UpdateAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use App\Services\AppointmentSlotService;
use Illuminate\Support\Facades\DB;

class AppointmentController extends BaseV1Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Appointment::class);

        $query = Appointment::with(['doctor', 'patient']);

        $user = $request->user();

        if ($user->hasRole('Doctor') && ! $user->hasRole('Admin')) {
            $doctorId = $user->doctor?->id;
            $query->where('doctor_id', $doctorId ?? 0);
        }

        $query->when(
            $request->filled('status'),
            fn($q) => $q->where('status', $request->query('status'))
        );

        $query->when(
            $request->filled('doctor_id'),
            fn($q) => $q->where('doctor_id', $request->query('doctor_id'))
        );

        $query->when(
            $request->filled('patient_id'),
            fn($q) => $q->where('patient_id', $request->query('patient_id'))
        );

        $query->when(
            $request->filled('date'),
            fn($q) => $q->whereDate('appointment_date', $request->query('date'))
        );

        $query->when(
            $request->filled('date_from'),
            fn($q) => $q->whereDate('appointment_date', '>=', $request->query('date_from'))
        );

        $query->when(
            $request->filled('date_to'),
            fn($q) => $q->whereDate('appointment_date', '<=', $request->query('date_to'))
        );

        $query->when($request->filled('search'), function ($q) use ($request) {
            $term = '%' . $request->query('search') . '%';

            $q->where(function ($sub) use ($term) {
                $sub->whereHas('doctor', fn($d) => $d->where('name', 'like', $term))
                    ->orWhereHas('patient', fn($p) => $p->where('name', 'like', $term));
            });
        });

        $this->applySorting(
            $query,
            $request,
            ['id', 'appointment_date', 'created_at']
        );

        return $this->paginated(
            $query->paginate($this->perPage($request)),
            AppointmentResource::class
        );
    }

    public function store(
        StoreAppointmentRequest $request,
        AppointmentSlotService $slotService
    ): JsonResponse {
        $data = $request->validated();

        $this->authorize(
            'create',
            [Appointment::class, (int) $data['doctor_id']]
        );

        $appointment = DB::transaction(function () use ($data, $slotService) {

            $doctorId = (int) $data['doctor_id'];

            $appointmentTime = $data['appointment_time'] ?? null;

            if ($appointmentTime) {

                $hasActiveSchedules = \App\Models\DoctorSchedule::where(
                    'doctor_id',
                    $doctorId
                )
                    ->where('is_active', true)
                    ->exists();

                if ($hasActiveSchedules) {
                    return $slotService->bookSlot($data);
                }
            }

            // Fallback when no appointment time or no active schedules
            $this->ensureNoSlotConflict(
                $doctorId,
                $data['appointment_date'],
                $appointmentTime
            );

            return Appointment::create($data);
        });

        $appointment->load(['doctor', 'patient']);

        return $this->item(
            new AppointmentResource($appointment),
            'Appointment added successfully.',
            201
        );
    }

    public function show(Appointment $appointment): JsonResponse
    {
        $this->authorize('view', $appointment);

        $appointment->load(['doctor', 'patient']);

        return $this->item(new AppointmentResource($appointment));
    }

    public function update(
        UpdateAppointmentRequest $request,
        Appointment $appointment
    ): JsonResponse {
        $this->authorize('update', $appointment);

        $data = $request->validated();

        if (
            ! $request->user()->hasRole('Admin') &&
            (int) $data['doctor_id'] !== (int) $appointment->doctor_id
        ) {
            abort(403, 'You cannot reassign appointments to another doctor.');
        }

        $this->ensureNoSlotConflict(
            (int) $data['doctor_id'],
            $data['appointment_date'],
            $data['appointment_time'] ?? null,
            $appointment->id
        );

        $appointment->update($data);
        $appointment->load(['doctor', 'patient']);

        return $this->item(
            new AppointmentResource($appointment),
            'Appointment updated successfully.'
        );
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

    private function ensureNoSlotConflict(
        int $doctorId,
        string $date,
        ?string $time,
        ?int $ignoreId = null
    ): void {
        if (! $time) {
            return;
        }

        $normalizedTime = strlen($time) === 5 ? $time . ':00' : $time;

        $conflict = Appointment::where('doctor_id', $doctorId)
            ->whereDate('appointment_date', $date)
            ->where('appointment_time', $normalizedTime)
            ->where('status', '!=', 'cancelled')
            ->when(
                $ignoreId,
                fn($q) => $q->where('id', '!=', $ignoreId)
            )
            ->exists();

        if ($conflict) {
            throw ValidationException::withMessages([
                'appointment_time' => [
                    'This doctor already has an appointment at the selected date and time.',
                ],
            ]);
        }
    }
}
