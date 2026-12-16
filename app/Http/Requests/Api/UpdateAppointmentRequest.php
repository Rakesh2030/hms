<?php
// app/Http/Requests/Api/UpdateAppointmentRequest.php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(['Admin', 'Doctor']) ?? false;
    }

    public function rules(): array
    {
        return [
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'appointment_date' => ['required', 'date'],
            'appointment_time' => ['nullable', 'date_format:H:i,H:i:s'],
            'status' => ['required', 'in:pending,approved,completed,cancelled'],
            'problem' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
