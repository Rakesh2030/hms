<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AppointmentSlotService
{
    public function getAvailableSlots(Doctor $doctor, string $date): array
    {
        $targetDate = Carbon::parse($date)->startOfDay();
        $dayOfWeek = $targetDate->dayOfWeek;

        $schedules = DoctorSchedule::where('doctor_id', $doctor->id)
            ->where('day_of_week', $dayOfWeek)
            ->where('is_active', true)
            ->orderBy('start_time')
            ->get();

        if ($schedules->isEmpty()) {
            return [];
        }

        $bookedTimes = Appointment::where('doctor_id', $doctor->id)
            ->whereDate('appointment_date', $targetDate->toDateString())
            ->where('status', '!=', 'cancelled')
            ->pluck('appointment_time')
            ->filter()
            ->map(fn ($t) => substr((string) $t, 0, 5))
            ->flip()
            ->all();

        $nowTime = Carbon::now()->format('H:i');
        $isToday = $targetDate->isToday();
        $isPastDate = $targetDate->isBefore(Carbon::today());
        $slots = [];

        if ($isPastDate) {
            return [];
        }

        foreach ($schedules as $schedule) {
            $cursor = Carbon::createFromFormat('H:i:s', strlen($schedule->start_time) === 5 ? $schedule->start_time.':00' : $schedule->start_time);
            $end = Carbon::createFromFormat('H:i:s', strlen($schedule->end_time) === 5 ? $schedule->end_time.':00' : $schedule->end_time);

            while ($cursor->copy()->addMinutes($schedule->slot_minutes)->lte($end)) {
                $slotTime = $cursor->format('H:i');

                if (! $isToday || $slotTime > $nowTime) {
                    $slots[$slotTime] = [
                        'time' => $slotTime,
                        'end_time' => $cursor->copy()->addMinutes($schedule->slot_minutes)->format('H:i'),
                        'available' => ! isset($bookedTimes[$slotTime]),
                    ];
                }

                $cursor->addMinutes($schedule->slot_minutes);
            }
        }

        ksort($slots);

        return array_values($slots);
    }

    public function bookSlot(array $attributes, bool $requireSchedule = true): Appointment
    {
        return DB::transaction(function () use ($attributes, $requireSchedule) {
            $doctor = Doctor::findOrFail($attributes['doctor_id']);
            $date = Carbon::parse($attributes['appointment_date'])->toDateString();
            $time = substr((string) $attributes['appointment_time'], 0, 5);

            // Lock existing appointments for this doctor + date to prevent race-condition double booking.
            $existingAppointments = Appointment::where('doctor_id', $doctor->id)
                ->whereDate('appointment_date', $date)
                ->where('status', '!=', 'cancelled')
                ->lockForUpdate()
                ->get();

            if ($requireSchedule) {
                $slots = collect($this->getAvailableSlots($doctor, $date));
                $matchedSlot = $slots->firstWhere('time', $time);

                if (! $matchedSlot) {
                    throw ValidationException::withMessages([
                        'appointment_time' => ['The selected time does not match an active schedule slot for this doctor.'],
                    ]);
                }
            }

            $alreadyBooked = $existingAppointments->contains(
                fn (Appointment $appt) => substr((string) $appt->appointment_time, 0, 5) === $time
            );

            if ($alreadyBooked) {
                throw ValidationException::withMessages([
                    'appointment_time' => ['This time slot is already booked. Please choose another slot.'],
                ]);
            }

            return Appointment::create([
                'doctor_id' => $doctor->id,
                'patient_id' => $attributes['patient_id'],
                'appointment_date' => $date,
                'appointment_time' => $time . ':00',
                'status' => $attributes['status'] ?? 'pending',
                'problem' => $attributes['problem'] ?? null,
            ]);
        });
    }
}