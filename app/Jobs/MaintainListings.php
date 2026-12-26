<?php

namespace App\Jobs;

use App\Models\OwnerProfile;
use App\Services\Listings\ListingMaintenance;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class MaintainListings implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 300;

    public function handle(ListingMaintenance $lifecycle): void
    {
        OwnerProfile::query()->select('id')->eachById(fn (OwnerProfile $owner) => $lifecycle->processOwner($owner->id));
    }
}
