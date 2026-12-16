<?php

namespace App\Policies;

use App\Models\DoctorSchedule;
use App\Models\User;

class DoctorSchedulePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->hasRole('Admin') ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->hasRole('Doctor');
    }

    public function view(User $user, DoctorSchedule $schedule): bool
    {
        return $user->hasRole('Doctor')
            && $user->doctor !== null
            && $schedule->doctor_id === $user->doctor->id;
    }

    public function create(User $user, ?int $doctorId = null): bool
    {
        if (! $user->hasRole('Doctor') || ! $user->doctor) {
            return false;
        }

        return $doctorId === null || $doctorId === $user->doctor->id;
    }

    public function update(User $user, DoctorSchedule $schedule): bool
    {
        return $this->view($user, $schedule);
    }

    public function delete(User $user, DoctorSchedule $schedule): bool
    {
        return $this->view($user, $schedule);
    }
}