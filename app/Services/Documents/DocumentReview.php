<?php

namespace App\Services\Documents;

use App\Enums\DocumentStatus;
use App\Enums\ListingStatus;
use App\Exceptions\BusinessRule;
use App\Models\AuditLog;
use App\Models\Listing;
use App\Models\OwnerDocument;
use App\Models\OwnerProfile;
use App\Models\PropertyDocument;
use App\Models\User;
use App\Notifications\WasiokEvent;
use Illuminate\Support\Facades\DB;

class DocumentReview
{
    public function review(OwnerDocument|PropertyDocument $document, User $reviewer, DocumentStatus $status, ?string $reason): OwnerDocument|PropertyDocument
    {
        $property = $document instanceof PropertyDocument ? $document->property : null;
        $ownerId = $document instanceof PropertyDocument ? $document->property->owner_profile_id : $document->owner_profile_id;

        return DB::transaction(function () use ($document, $reviewer, $status, $reason, $property, $ownerId): OwnerDocument|PropertyDocument {
            $owner = OwnerProfile::query()->lockForUpdate()->findOrFail($ownerId);
            $current = ($property ? $property->documents() : $owner->documents())->lockForUpdate()->latest('revision')->firstOrFail();
            $previousStatus = $status === DocumentStatus::Revoked ? DocumentStatus::Approved : DocumentStatus::Pending;

            if ($current->id !== $document->id || $current->status !== $previousStatus) {
                throw new BusinessRule('INVALID_DOCUMENT_STATE', 'La revisión solo se puede aplicar a la versión vigente en el estado correspondiente.');
            }

            $current->update($status === DocumentStatus::Revoked ? [
                'status' => $status,
                'revoked_by' => $reviewer->id,
                'revoked_at' => now(),
                'revocation_reason' => $reason,
            ] : [
                'status' => $status,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'rejection_reason' => $status === DocumentStatus::Rejected ? $reason : null,
            ]);

            if ($status === DocumentStatus::Revoked) {
                $query = Listing::query()->ownedBy($owner->id)->where('status', ListingStatus::Published);

                if ($property) {
                    $query->whereHas('room', fn ($room) => $room->where('property_id', $property->id));
                }

                $query->update(['status' => ListingStatus::Paused, 'pause_reason' => 'documents_revoked']);
            }

            AuditLog::record($reviewer, $current, 'document.'.$status->value);
            $owner->user->notify(new WasiokEvent(
                'document.'.$status->value,
                match ($status) {
                    DocumentStatus::Approved => 'Se aprobó uno de tus documentos.',
                    DocumentStatus::Rejected => 'Un documento fue observado. Consulta el motivo en tu cuenta.',
                    default => 'Se revocó la aprobación de un documento. Consulta tu cuenta.',
                },
                $current->id,
            ));

            return $current;
        }, 3);
    }
}
