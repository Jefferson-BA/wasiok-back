<?php

namespace App\Http\Controllers\Api\Billing;

use App\Http\Requests\Api\Billing\PlanUpdateRequest;
use App\Models\Plan;
use Illuminate\Http\JsonResponse;

class PlanController
{
    public function plans(): JsonResponse
    {
        $plans = Plan::query()->where('is_active', true)->orderBy('price_cents')->orderBy('id')
            ->get(['code', 'name', 'price_cents', 'duration_days', 'publication_limit', 'extra_slots', 'featured_slots', 'includes_verified_badge']);

        return response()->json(['data' => $plans]);
    }

    public function updatePlan(PlanUpdateRequest $request, Plan $plan): JsonResponse
    {
        $plan->update($request->validated());

        return response()->json(['data' => $plan->only(['code', 'name', 'price_cents', 'is_active'])]);
    }
}
