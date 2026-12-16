<?php
// app/Http/Requests/Api/UpdateBedAllotmentRequest.php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBedAllotmentRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->hasRole('Admin') ?? false; }

    public function rules(): array
    {
        return [
            'bed_id' => ['required', 'integer', 'exists:beds,id'],
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'allotment_date' => ['required', 'date'],
            'discharge_date' => ['nullable', 'date', 'after_or_equal:allotment_date'],
            'status' => ['required', 'in:admitted,discharged'],
        ];
    }
}