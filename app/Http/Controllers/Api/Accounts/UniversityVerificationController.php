<?php

namespace App\Http\Controllers\Api\Accounts;

use App\Http\Requests\Api\Accounts\UniversityEmailRequest;
use App\Services\Accounts\UniversityVerification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class UniversityVerificationController
{
    public function university(UniversityEmailRequest $request, UniversityVerification $verification): Response
    {
        $verification->send($request->user()->tenantProfile()->firstOrFail(), (string) $request->validated('email'));

        return response()->noContent(202);
    }

    public function confirmUniversity(Request $request, string $reference, UniversityVerification $verification): JsonResponse
    {
        $verification->confirm($request->user()->tenantProfile()->firstOrFail(), $reference);

        return response()->json(['data' => ['subtype' => 'universitario', 'university_confirmation_status' => 'confirmed']]);
    }
}
