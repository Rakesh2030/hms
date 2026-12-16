<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\StoreBedRequest;
use App\Http\Requests\Api\UpdateBedRequest;
use App\Http\Resources\BedResource;
use App\Models\Bed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BedController extends BaseV1Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Bed::with('room');

        $query->when(
            $request->filled('status'),
            fn($q) => $q->where('status', $request->query('status'))
        );

        $query->when(
            $request->filled('room_id'),
            fn($q) => $q->where('room_id', $request->query('room_id'))
        );

        $query->when($request->filled('search'), function ($q) use ($request) {
            $term = '%' . $request->query('search') . '%';

            $q->where('bed_number', 'like', $term);
        });

        $this->applySorting(
            $query,
            $request,
            ['id', 'bed_number', 'status', 'created_at']
        );

        return $this->paginated(
            $query->paginate($this->perPage($request)),
            BedResource::class
        );
    }

    public function store(StoreBedRequest $request): JsonResponse
    {
        $bed = Bed::create($request->validated());

        $bed->load('room');

        return $this->item(
            new BedResource($bed),
            'Bed added successfully.',
            201
        );
    }

    public function show(Bed $bed): JsonResponse
    {
        $bed->load('room');

        return $this->item(new BedResource($bed));
    }

    public function update(
        UpdateBedRequest $request,
        Bed $bed
    ): JsonResponse {
        $bed->update($request->validated());
        $bed->load('room');

        return $this->item(
            new BedResource($bed),
            'Bed updated successfully.'
        );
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
