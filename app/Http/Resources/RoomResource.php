<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoomResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'room_number' => $this->room_number,
            'room_type' => $this->room_type,
            'floor' => $this->floor,
            'price_per_day' => (int) $this->price_per_day,
            'beds_count' => $this->whenCounted('beds'),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
