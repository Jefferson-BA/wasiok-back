<?php

namespace App\Http\Controllers\Api\Billing;

use App\Exceptions\BusinessRule;
use App\Http\Requests\Api\Billing\CheckoutRequest;
use App\Http\Resources\PurchaseResource;
use App\Models\Purchase;
use App\Services\Billing\Checkout;
use App\Services\Billing\PaymentSettlement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PurchaseController
{
    public function checkout(CheckoutRequest $request, Checkout $checkout): JsonResponse
    {
        $purchase = $checkout->start(
            $request->user()->ownerProfile()->firstOrFail(),
            (string) $request->validated('plan_code'),
            (int) $request->validated('quantity', 1),
            (string) $request->validated('idempotency_key'),
        );

        return (new PurchaseResource($purchase))->response()->setStatusCode($purchase->wasRecentlyCreated ? 201 : 200);
    }

    public function purchases(Request $request): AnonymousResourceCollection
    {
        return PurchaseResource::collection($request->user()->ownerProfile()->firstOrFail()
            ->purchases()->orderByDesc('id')->paginate());
    }

    public function purchase(Purchase $purchase): PurchaseResource
    {
        Gate::authorize('view', $purchase);

        return new PurchaseResource($purchase->load('payments'));
    }

    public function confirm(Purchase $purchase, PaymentSettlement $settlement): PurchaseResource
    {
        Gate::authorize('view', $purchase);

        if (! app()->environment('local', 'testing') || config('wasiok.payment_driver') !== 'local') {
            throw new BusinessRule('PAYMENTS_DISABLED', 'Los cobros de prueba no están habilitados.', 503);
        }

        return new PurchaseResource($settlement->confirm($purchase));
    }
}
