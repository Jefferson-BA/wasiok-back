<?php

namespace App\Services\Documents;

use App\Enums\DocumentStatus;
use App\Enums\UtilityKind;
use App\Exceptions\BusinessRule;
use App\Models\OwnerDocument;
use App\Models\OwnerProfile;
use App\Models\Property;
use App\Models\PropertyDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class DocumentSubmission
{
    public function upload(OwnerProfile $owner, ?Property $property, UploadedFile $file, ?UtilityKind $kind): OwnerDocument|PropertyDocument
    {
        $path = $file->store('submissions', 'verification_documents');

        if ($path === false) {
            throw new RuntimeException('No se pudo guardar el documento.');
        }

        try {
            return DB::transaction(function () use ($owner, $property, $path, $kind): OwnerDocument|PropertyDocument {
                OwnerProfile::query()->lockForUpdate()->findOrFail($owner->id);
                $documents = $property ? $property->documents() : $owner->documents();
                $current = $documents->latest('revision')->first();

                if ($current && in_array($current->status, [DocumentStatus::Pending, DocumentStatus::Approved], true)) {
                    throw new BusinessRule('DOCUMENT_ALREADY_SUBMITTED', 'Ya existe un documento pendiente o aprobado.');
                }

                $attributes = [
                    'revision' => ($current->revision ?? 0) + 1,
                    'private_path' => $path,
                    'status' => DocumentStatus::Pending,
                ];

                if ($property) {
                    return $property->documents()->create([...$attributes, 'kind' => $kind]);
                }

                return $owner->documents()->create($attributes);
            }, 3);
        } catch (Throwable $exception) {
            Storage::disk('verification_documents')->delete($path);

            throw $exception;
        }
    }
}
