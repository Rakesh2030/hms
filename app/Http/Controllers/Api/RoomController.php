<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreRoomRequest;
use App\Http\Requests\Api\UpdateRoomRequest;
use App\Models\Room;
use Illuminate\Http\JsonResponse;

class RoomController extends Controller
{
    public function index(): JsonResponse
    {
        $rooms = Room::latest()->get();

        return response()->json([
            'status' => true,
            'data' => $rooms,
        ]);
    }

    public function store(StoreRoomRequest $request): JsonResponse
    {
        $data = $request->validated();

        $room = Room::create($data);

        return response()->json([
            'status' => true,
            'message' => 'Room added successfully.',
            'data' => $room,
        ], 201);
    }

    public function show(Room $room): JsonResponse
    {
        return response()->json([
            'status' => true,
            'data' => $room,
        ]);
    }

    public function update(
        UpdateRoomRequest $request,
        Room $room
    ): JsonResponse {

        $data = $request->validated();

        $room->update($data);

        return response()->json([
            'status' => true,
            'message' => 'Room updated successfully.',
            'data' => $room->fresh(),
        ]);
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
