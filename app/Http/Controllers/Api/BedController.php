<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreBedRequest;
use App\Http\Requests\Api\UpdateBedRequest;
use App\Models\Bed;
use Illuminate\Http\JsonResponse;

class BedController extends Controller
{
    public function index(): JsonResponse
    {
        $beds = Bed::with('room')->latest()->get();

        return response()->json([
            'status' => true,
            'data' => $beds,
        ]);
    }

    public function store(StoreBedRequest $request): JsonResponse
    {
        $data = $request->validated();

        $bed = Bed::create($data);

        return response()->json([
            'status' => true,
            'message' => 'Bed added successfully.',
            'data' => $bed,
        ], 201);
    }

    public function show(Bed $bed): JsonResponse
    {
        $bed->load('room');

        return response()->json([
            'status' => true,
            'data' => $bed,
        ]);
    }

    public function update(
        UpdateBedRequest $request,
        Bed $bed
    ): JsonResponse {

        $data = $request->validated();

        $bed->update($data);

        return response()->json([
            'status' => true,
            'message' => 'Bed updated successfully.',
            'data' => $bed->fresh(),
        ]);
    }

    public function destroy(Bed $bed): JsonResponse
    {
        $bed->delete();

        return response()->json([
            'status' => true,
            'message' => 'Bed deleted successfully.',
        ]);
    }
}
