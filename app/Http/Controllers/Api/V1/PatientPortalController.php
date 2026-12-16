<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\AppointmentResource;
use App\Http\Resources\PrescriptionResource;
use App\Http\Resources\BillingResource;
use App\Models\Appointment;
use App\Models\Billing;
use App\Models\Prescription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Http\Requests\Api\BookPatientAppointmentRequest;
use App\Http\Resources\DoctorResource;
use App\Models\Doctor;
use App\Services\AppointmentSlotService;

class PatientPortalController extends BaseV1Controller
{
    /**
     * Get logged-in patient's appointments.
     */
    public function appointments(Request $request): JsonResponse
    {
        $patient = $request->user()->patient;

        $query = Appointment::with(['doctor', 'patient'])
            ->where('patient_id', $patient?->id ?? 0)
            ->latest();

        // Filter appointments by status.
        $query->when(
            $request->filled('status'),
            fn($q) => $q->where(
                'status',
                $request->query('status')
            )
        );

        return $this->paginated(
            $query->paginate($this->perPage($request)),
            AppointmentResource::class
        );
    }

    /**
     * Get logged-in patient's prescriptions.
     */
    public function prescriptions(Request $request): JsonResponse
    {
        $patient = $request->user()->patient;

        $query = Prescription::with(['doctor', 'patient'])
            ->where('patient_id', $patient?->id ?? 0)
            ->latest();

        return $this->paginated(
            $query->paginate($this->perPage($request)),
            PrescriptionResource::class
        );
    }

    /**
     * Get logged-in patient's billing records.
     */
    public function billings(Request $request): JsonResponse
    {
        $patient = $request->user()->patient;

        $query = Billing::with('patient')
            ->where('patient_id', $patient?->id ?? 0)
            ->latest();

        // Filter bills by payment status.
        $query->when(
            $request->filled('payment_status'),
            fn($q) => $q->where(
                'payment_status',
                $request->query('payment_status')
            )
        );

        return $this->paginated(
            $query->paginate($this->perPage($request)),
            BillingResource::class
        );
    }
    public function doctors(Request $request): JsonResponse
    {
        $query = Doctor::query()
            ->when($request->filled('specialization'), fn($q) => $q->where('specialization', $request->query('specialization')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->query('search') . '%';
                $q->where(fn($sub) => $sub
                    ->where('name', 'like', $term)
                    ->orWhere('specialization', 'like', $term));
            });

        $this->applySorting($query, $request, ['id', 'name', 'specialization'], 'name');

        return $this->paginated($query->paginate($this->perPage($request)), DoctorResource::class);
    }

    public function bookAppointment(BookPatientAppointmentRequest $request, AppointmentSlotService $slotService): JsonResponse
    {
        $patient = $request->user()->patient;

        if (! $patient) {
            return response()->json([
                'status' => false,
                'message' => 'Patient profile not found for this account.',
            ], 422);
        }

        $data = $request->validated();
        $data['patient_id'] = $patient->id;
        $data['status'] = 'pending';

        $appointment = $slotService->bookSlot($data, requireSchedule: true);
        $appointment->load(['doctor', 'patient']);

        return $this->item(new AppointmentResource($appointment), 'Appointment booked successfully.', 201);
    }

    public function cancelAppointment(Request $request, Appointment $appointment): JsonResponse
    {
        $this->authorize('view', $appointment);

        if (in_array($appointment->status, ['completed', 'cancelled'], true)) {
            return response()->json([
                'status' => false,
                'message' => "Cannot cancel an appointment with status '{$appointment->status}'.",
            ], 422);
        }

        $appointment->update(['status' => 'cancelled']);
        $appointment->load(['doctor', 'patient']);

        return $this->item(new AppointmentResource($appointment), 'Appointment cancelled successfully.');
    }
}
