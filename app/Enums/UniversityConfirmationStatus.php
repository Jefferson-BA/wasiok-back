<?php

namespace App\Enums;

enum UniversityConfirmationStatus: string
{
    case Unconfirmed = 'unconfirmed';
    case Pending = 'pending';
    case Confirmed = 'confirmed';
}
