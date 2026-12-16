<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\StoreRoomRequest;
use App\Http\Requests\Api\UpdateRoomRequest;
use App\Http\Resources\RoomResource;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoomController extends BaseV1Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Room::query()->withCount('beds');

        $query->when($request->filled('search'), function ($q) use ($request) {
            $term = '%' . $request->query('search') . '%';

            $q->where(function ($sub) use ($term) {
                $sub->where('room_number', 'like', $term)
                    ->orWhere('room_type', 'like', $term);
            });
        });

        $query->when(
            $request->filled('room_type'),
            fn ($q) => $q->where('room_type', $request->query('room_type'))
        );

        $query->when(
            $request->filled('floor'),
            fn ($q) => $q->where('floor', $request->query('floor'))
        );

        $this->applySorting(
            $query,
            $request,
            ['id', 'room_number', 'room_type', 'price_per_day', 'created_at']
        );

        return $this->paginated(
            $query->paginate($this->perPage($request)),
            RoomResource::class
        );
    }

    public function store(StoreRoomRequest $request): JsonResponse
    {
        $room = Room::create($request->validated());

        return $this->item(
            new RoomResource($room->loadCount('beds')),
            'Room added successfully.',
            201
        );
    }

    public function show(Room $room): JsonResponse
    {
        $room->loadCount('beds');

        return $this->item(new RoomResource($room));
    }

    public function update(
        UpdateRoomRequest $request,
        Room $room
    ): JsonResponse {
        $room->update($request->validated());
        $room->loadCount('beds');

        return $this->item(
            new RoomResource($room),
            'Room updated successfully.'
        );
    }

    public function destroy(Room $room): JsonResponse
    {
        $room->delete();

        return response()->json([
            'status' => true,
            'message' => 'Room deleted successfully.',
        ]);
    }
}
