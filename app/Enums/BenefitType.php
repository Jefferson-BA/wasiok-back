<?php

namespace App\Enums;

enum BenefitType: string
{
    case VerifiedBadge = 'verified_badge';
    case ExtraSlot = 'extra_slot';
    case PublicationLimit = 'publication_limit';
    case FeaturedListing = 'featured_listing';
}
