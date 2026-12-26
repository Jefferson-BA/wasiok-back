<?php

namespace App\Http\Controllers\Api\Documents;

use App\Enums\UtilityKind;
use App\Http\Requests\Api\Documents\DocumentUploadRequest;
use App\Http\Resources\DocumentResource;
use App\Models\Property;
use App\Services\Documents\DocumentSubmission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

class DocumentController
{
    public function index(Request $request, ?Property $property = null): AnonymousResourceCollection
    {
        if ($property) {
            Gate::authorize('update', $property);

            return DocumentResource::collection($property->documents()->latest('revision')->paginate());
        }

        return DocumentResource::collection($request->user()->ownerProfile()->firstOrFail()->documents()->latest('revision')->paginate());
    }

    public function store(DocumentUploadRequest $request, DocumentSubmission $documents, ?Property $property = null): DocumentResource
    {
        if ($property) {
            Gate::authorize('update', $property);
        }

        $file = $request->file('file');
        abort_unless($file instanceof UploadedFile, 422);

        return new DocumentResource($documents->upload(
            $request->user()->ownerProfile()->firstOrFail(),
            $property,
            $file,
            $property ? UtilityKind::from((string) $request->validated('kind')) : null,
        ));
    }
}
