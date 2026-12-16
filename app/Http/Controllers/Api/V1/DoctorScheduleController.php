<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\StoreDoctorScheduleRequest;
use App\Http\Requests\Api\UpdateDoctorScheduleRequest;
use App\Http\Resources\DoctorScheduleResource;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Services\AppointmentSlotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DoctorScheduleController extends BaseV1Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', DoctorSchedule::class);

        $query = DoctorSchedule::with('doctor');
        $user = $request->user();

        if ($user->hasRole('Doctor') && ! $user->hasRole('Admin')) {
            $query->where('doctor_id', $user->doctor?->id ?? 0);
        }

        $query->when($request->filled('doctor_id'), fn($q) => $q->where('doctor_id', $request->query('doctor_id')));
        $query->when($request->filled('day_of_week'), fn($q) => $q->where('day_of_week', $request->query('day_of_week')));
        $query->when($request->filled('is_active'), fn($q) => $q->where('is_active', $request->boolean('is_active')));

        $this->applySorting($query, $request, ['id', 'day_of_week', 'start_time', 'created_at'], 'day_of_week');

        return $this->paginated($query->paginate($this->perPage($request)), DoctorScheduleResource::class);
    }

    public function store(StoreDoctorScheduleRequest $request): JsonResponse
    {
        $data = $request->validated();
        $this->authorize('create', [DoctorSchedule::class, (int) $data['doctor_id']]);

        $this->ensureNoScheduleOverlap(
            (int) $data['doctor_id'],
            (int) $data['day_of_week'],
            $data['start_time'],
            $data['end_time']
        );

        $schedule = DoctorSchedule::create($data + ['is_active' => $data['is_active'] ?? true]);
        $schedule->load('doctor');

        return $this->item(new DoctorScheduleResource($schedule), 'Doctor schedule created successfully.', 201);
    }

    public function show(DoctorSchedule $doctorSchedule): JsonResponse
    {
        $this->authorize('view', $doctorSchedule);
        $doctorSchedule->load('doctor');

        return $this->item(new DoctorScheduleResource($doctorSchedule));
    }

    public function update(UpdateDoctorScheduleRequest $request, DoctorSchedule $doctorSchedule): JsonResponse
    {
        $this->authorize('update', $doctorSchedule);
        $data = $request->validated();

        if (! $request->user()->hasRole('Admin') && (int) $data['doctor_id'] !== (int) $doctorSchedule->doctor_id) {
            abort(403, 'You cannot reassign schedules to another doctor.');
        }

        $this->ensureNoScheduleOverlap(
            (int) $data['doctor_id'],
            (int) $data['day_of_week'],
            $data['start_time'],
            $data['end_time'],
            $doctorSchedule->id
        );

        $doctorSchedule->update($data);
        $doctorSchedule->load('doctor');

        return $this->item(new DoctorScheduleResource($doctorSchedule->fresh()), 'Doctor schedule updated successfully.');
    }

    public function destroy(DoctorSchedule $doctorSchedule): JsonResponse
    {
        $this->authorize('delete', $doctorSchedule);
        $doctorSchedule->delete();

        return response()->json(['status' => true, 'message' => 'Doctor schedule deleted successfully.']);
    }

    public function availableSlots(Request $request, Doctor $doctor, AppointmentSlotService $slotService): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date', 'after_or_equal:today'],
        ]);

        $slots = $slotService->getAvailableSlots($doctor, $validated['date']);

        return response()->json([
            'status' => true,
            'message' => 'Available slots retrieved successfully.',
            'data' => [
                'doctor_id' => $doctor->id,
                'doctor_name' => $doctor->name,
                'specialization' => $doctor->specialization,
                'date' => $validated['date'],
                'slots' => $slots,
            ],
        ]);
    }

    private function ensureNoScheduleOverlap(int $doctorId, int $dayOfWeek, string $startTime, string $endTime, ?int $ignoreId = null): void
    {
        $start = strlen($startTime) === 5 ? $startTime . ':00' : $startTime;
        $end = strlen($endTime) === 5 ? $endTime . ':00' : $endTime;

        $overlap = DoctorSchedule::where('doctor_id', $doctorId)
            ->where('day_of_week', $dayOfWeek)
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start)
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages([
                'start_time' => ['This shift overlaps with an existing schedule for this doctor on the selected day.'],
            ]);
        }
    }
}
