<?php

namespace App\Http\Controllers\Api\Properties;

use App\Http\Requests\Api\Properties\RoomRequest;
use App\Models\Property;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class RoomController
{
    public function addRoom(RoomRequest $request, Property $property): JsonResponse
    {
        Gate::authorize('update', $property);
        $room = $property->rooms()->firstOrCreate(
            ['reference' => $request->validated('reference')],
            ['size_square_metres' => $request->validated('size_square_metres')],
        );

        return response()->json(['data' => $room->only(['id', 'reference', 'size_square_metres'])], $room->wasRecentlyCreated ? 201 : 200);
    }
}
