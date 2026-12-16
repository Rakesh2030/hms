<?php
// app/Policies/PatientPolicy.php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;

class PatientPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->hasRole('Admin') ? true : null;
    }

    public function view(User $user, Patient $patient): bool
    {
        return $user->hasRole('Patient')
            && $user->patient !== null
            && $patient->id === $user->patient->id;
    }
}