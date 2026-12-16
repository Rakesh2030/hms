<?php
// app/Http/Requests/Api/StoreRoomRequest.php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class StoreRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('Admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'room_number' => ['required', 'string', 'max:50', 'unique:rooms,room_number'],
            'room_type' => ['required', 'string', 'max:100'],
            'floor' => ['nullable', 'string', 'max:50'],
            'price_per_day' => ['required', 'integer', 'min:0'],
        ];
    }
}
