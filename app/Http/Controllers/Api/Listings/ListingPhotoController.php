<?php

namespace App\Http\Controllers\Api\Listings;

use App\Exceptions\BusinessRule;
use App\Http\Requests\Api\Listings\ListingPhotoRequest;
use App\Models\Listing;
use App\Models\ListingPhoto;
use App\Models\OwnerProfile;
use App\Services\Listings\ListingCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ListingPhotoController
{
    public function publicPhoto(Listing $listing, ListingPhoto $photo, ListingCatalog $catalog): StreamedResponse
    {
        $catalog->visible()->findOrFail($listing->id);

        return $this->stream($listing, $photo);
    }

    public function ownerPhoto(Listing $listing, ListingPhoto $photo): StreamedResponse
    {
        Gate::authorize('update', $listing);

        return $this->stream($listing, $photo);
    }

    public function store(ListingPhotoRequest $request, Listing $listing): JsonResponse
    {
        Gate::authorize('update', $listing);
        $file = $request->file('file');
        abort_unless($file instanceof UploadedFile, 422);

        $storage = Storage::disk('local');
        $path = $file->store('listing-photos', 'local');

        if ($path === false) {
            throw new RuntimeException('No se pudo guardar la foto.');
        }

        try {
            $photo = DB::transaction(function () use ($listing, $path): ListingPhoto {
                OwnerProfile::query()->lockForUpdate()->findOrFail($listing->room->property->owner_profile_id);
                $locked = Listing::query()->lockForUpdate()->findOrFail($listing->id);

                if ($locked->photos()->count() >= 12) {
                    throw new BusinessRule('PHOTO_LIMIT_REACHED', 'Un anuncio admite hasta doce fotos.');
                }

                return $locked->photos()->create([
                    'storage_path' => $path,
                    'position' => (int) $locked->photos()->max('position') + 1,
                ]);
            }, 3);
        } catch (Throwable $exception) {
            $storage->delete($path);

            throw $exception;
        }

        return response()->json(['data' => [
            'id' => $photo->id,
            'position' => $photo->position,
            'url' => route('api.v1.owner.photos.show', [$listing, $photo], false),
        ]], 201);
    }

    public function destroy(Listing $listing, ListingPhoto $photo): Response
    {
        Gate::authorize('update', $listing);
        abort_unless($photo->listing_id === $listing->id, 404);
        $photo->delete();
        Storage::disk('local')->delete($photo->storage_path);

        return response()->noContent();
    }

    private function stream(Listing $listing, ListingPhoto $photo): StreamedResponse
    {
        abort_unless($photo->listing_id === $listing->id && Storage::disk('local')->exists($photo->storage_path), 404);

        return Storage::disk('local')->response($photo->storage_path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
