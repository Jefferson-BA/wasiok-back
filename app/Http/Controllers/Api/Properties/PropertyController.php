<?php

namespace App\Http\Controllers\Api\Properties;

use App\Http\Requests\Api\Properties\PropertyRequest;
use App\Http\Resources\PropertyResource;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PropertyController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return PropertyResource::collection($request->user()->ownerProfile()->firstOrFail()
            ->properties()->with('rooms')->orderBy('id')->paginate());
    }

    public function store(PropertyRequest $request): PropertyResource
    {
        $property = $request->user()->ownerProfile()->firstOrFail()->properties()->create($request->validated());

        return new PropertyResource($property);
    }

    public function show(Property $property): PropertyResource
    {
        Gate::authorize('update', $property);

        return new PropertyResource($property->load('rooms'));
    }

    public function update(PropertyRequest $request, Property $property): PropertyResource
    {
        Gate::authorize('update', $property);
        $property->update($request->validated());

        return new PropertyResource($property->load('rooms'));
    }
}
