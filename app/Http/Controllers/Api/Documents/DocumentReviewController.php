<?php

namespace App\Http\Controllers\Api\Documents;

use App\Enums\DocumentStatus;
use App\Http\Requests\Api\Documents\DocumentReviewRequest;
use App\Http\Resources\DocumentResource;
use App\Http\Resources\PendingDocumentResource;
use App\Models\OwnerDocument;
use App\Models\PropertyDocument;
use App\Services\Documents\DocumentReview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DocumentReviewController
{
    public function pending(string $scope): AnonymousResourceCollection
    {
        $ownerRelation = $scope === 'identity' ? 'ownerProfile.user' : 'property.ownerProfile.user';

        return PendingDocumentResource::collection($this->queryFor($scope)
            ->with($ownerRelation.':id,name')
            ->where('status', DocumentStatus::Pending)
            ->oldest('id')
            ->paginate());
    }

    public function review(DocumentReviewRequest $request, string $scope, int $id, DocumentReview $documents): DocumentResource
    {
        return new DocumentResource($documents->review(
            $this->queryFor($scope)->findOrFail($id),
            $request->user(),
            DocumentStatus::from((string) $request->validated('status')),
            $request->validated('reason'),
        ));
    }

    /** @return Builder<OwnerDocument>|Builder<PropertyDocument> */
    private function queryFor(string $scope): Builder
    {
        return $scope === 'identity' ? OwnerDocument::query() : PropertyDocument::query();
    }
}
