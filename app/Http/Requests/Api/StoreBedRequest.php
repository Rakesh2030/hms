<?php
// app/Http/Requests/Api/StoreBedRequest.php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBedRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('Admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'bed_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('beds', 'bed_number')->where('room_id', $this->input('room_id')),
            ],
            'status' => ['required', 'in:available,occupied'],
        ];
    }
}
