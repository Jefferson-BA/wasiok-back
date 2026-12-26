<?php

namespace App\Http\Controllers\Api\Documents;

use App\Models\AuditLog;
use App\Models\OwnerDocument;
use App\Models\PropertyDocument;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentDownloadController
{
    public function download(Request $request, string $scope, int $id): StreamedResponse
    {
        $document = $this->queryFor($scope)->findOrFail($id);
        $owner = $document instanceof PropertyDocument ? $document->property->ownerProfile : $document->ownerProfile;
        $user = $request->user();
        $administrative = $user->id !== $owner->user_id;

        if ($administrative) {
            Gate::authorize('documents.review');
        }

        $storage = Storage::disk('verification_documents');
        abort_unless($storage->exists($document->private_path), 404);

        if ($administrative) {
            AuditLog::record($user, $document, 'document.downloaded');
        }

        return $storage->download($document->private_path, 'documento-'.basename($document->private_path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** @return Builder<OwnerDocument>|Builder<PropertyDocument> */
    private function queryFor(string $scope): Builder
    {
        return $scope === 'identity' ? OwnerDocument::query() : PropertyDocument::query();
    }
}
