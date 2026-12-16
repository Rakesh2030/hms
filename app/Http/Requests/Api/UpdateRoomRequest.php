<?php
// app/Http/Requests/Api/UpdateRoomRequest.php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('Admin') ?? false;
    }

    public function rules(): array
    {
        $room = $this->route('room');

        return [
            'room_number' => ['required', 'string', 'max:50', Rule::unique('rooms', 'room_number')->ignore($room->id)],
            'room_type' => ['required', 'string', 'max:100'],
            'floor' => ['nullable', 'string', 'max:50'],
            'price_per_day' => ['required', 'integer', 'min:0'],
        ];
    }
}
