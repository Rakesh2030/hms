<?php

namespace App\Policies;

use App\Models\Prescription;
use App\Models\User;

class PrescriptionPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->hasRole('Admin') ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Doctor', 'Patient']);
    }

    public function view(User $user, Prescription $prescription): bool
    {
        if ($user->hasRole('Doctor')) {
            return $user->doctor !== null && $prescription->doctor_id === $user->doctor->id;
        }

        if ($user->hasRole('Patient')) {
            return $user->patient !== null && $prescription->patient_id === $user->patient->id;
        }

        return false;
    }

    public function create(User $user, ?int $doctorId = null): bool
    {
        if (! $user->hasRole('Doctor') || ! $user->doctor) {
            return false;
        }

        return $doctorId === null || $doctorId === $user->doctor->id;
    }

    public function update(User $user, Prescription $prescription): bool
    {
        return $user->hasRole('Doctor')
            && $user->doctor !== null
            && $prescription->doctor_id === $user->doctor->id;
    }

    public function delete(User $user, Prescription $prescription): bool
    {
        return $this->update($user, $prescription);
    }
}
