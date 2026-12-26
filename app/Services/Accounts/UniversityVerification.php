<?php

namespace App\Services\Accounts;

use App\Enums\TenantSubtype;
use App\Enums\UniversityConfirmationStatus;
use App\Exceptions\BusinessRule;
use App\Models\TenantProfile;
use App\Models\UniversityDomain;
use App\Notifications\VerifyUniversityEmail;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class UniversityVerification
{
    public function send(TenantProfile $profile, string $email): void
    {
        $email = Str::lower(trim($email));
        $domainName = Str::afterLast($email, '@');
        $reference = (string) Str::uuid();

        try {
            DB::transaction(function () use ($profile, $email, $domainName, $reference): void {
                $domain = UniversityDomain::query()->where('domain', $domainName)->where('is_active', true)->first();

                if (! $domain) {
                    throw new BusinessRule('UNIVERSITY_DOMAIN_NOT_ALLOWED', 'El dominio universitario no está habilitado.', 422);
                }

                $locked = TenantProfile::query()->lockForUpdate()->findOrFail($profile->id);

                if ($locked->university_email === $email && $locked->university_confirmation_status === UniversityConfirmationStatus::Confirmed) {
                    throw new BusinessRule('UNIVERSITY_EMAIL_ALREADY_CONFIRMED', 'Ese correo ya está confirmado.');
                }

                $locked->update([
                    'university_domain_id' => $domain->id,
                    'university_email' => $email,
                    'university_confirmation_status' => UniversityConfirmationStatus::Pending,
                    'university_confirmed_at' => null,
                    'university_confirmation_reference' => $reference,
                    'subtype' => TenantSubtype::Standard,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            throw new BusinessRule('UNIVERSITY_EMAIL_IN_USE', 'Ese correo universitario no está disponible.', 422);
        }

        $url = URL::temporarySignedRoute('api.v1.university.verify', now()->addHour(), ['reference' => $reference]);
        Notification::route('mail', $email)->notify(new VerifyUniversityEmail($url));
    }

    public function confirm(TenantProfile $profile, string $reference): void
    {
        DB::transaction(function () use ($profile, $reference): void {
            $locked = TenantProfile::query()->lockForUpdate()->findOrFail($profile->id);

            if ($locked->university_confirmation_reference !== $reference
                || $locked->university_confirmation_status !== UniversityConfirmationStatus::Pending
                || ! $locked->universityDomain?->is_active) {
                throw new BusinessRule('UNIVERSITY_VERIFICATION_INVALID', 'El enlace ya no corresponde a una confirmación pendiente.');
            }

            $locked->update([
                'university_confirmation_status' => UniversityConfirmationStatus::Confirmed,
                'university_confirmed_at' => now(),
                'university_confirmation_reference' => null,
                'subtype' => TenantSubtype::University,
            ]);
        }, 3);
    }
}
