<?php

namespace App\Http\Controllers\Api\Accounts;

use App\Http\Requests\Api\Accounts\UniversityDomainRequest;
use App\Models\UniversityDomain;
use Illuminate\Http\JsonResponse;

class UniversityDomainController
{
    public function universityDomains(): JsonResponse
    {
        return response()->json(['data' => UniversityDomain::query()->orderBy('domain')->get(['domain', 'institution', 'is_active'])]);
    }

    public function saveUniversityDomain(UniversityDomainRequest $request): JsonResponse
    {
        $domain = UniversityDomain::query()->updateOrCreate(
            ['domain' => $request->validated('domain')],
            $request->safe()->only(['institution', 'is_active']),
        );

        return response()->json(['data' => $domain->only(['domain', 'institution', 'is_active'])]);
    }
}
