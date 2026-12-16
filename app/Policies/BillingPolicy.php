<?php
// app/Policies/BillingPolicy.php

namespace App\Policies;

use App\Models\Billing;
use App\Models\User;

class BillingPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->hasRole('Admin') ? true : null;
    }

    public function view(User $user, Billing $billing): bool
    {
        return $user->hasRole('Patient')
            && $user->patient !== null
            && $billing->patient_id === $user->patient->id;
    }
}