<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConfirmPaymentRequest;
use App\Http\Requests\CreateDealRequest;
use App\Http\Resources\DealEventResource;
use App\Http\Resources\DealResource;
use App\Services\Deals\ConfirmPaymentService;
use App\Services\Deals\CreateDealService;
use App\Services\Deals\CreatePaymentIntentService;
use App\Services\Deals\GetDealService;
use App\Services\Deals\GetDealTimelineService;
use App\Services\Deals\LockUnitService;
use App\Services\Deals\ReviewConditionsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;

class DealController extends Controller
{
    public function __construct(
        private readonly CreateDealService $createDealService,
        private readonly LockUnitService $lockUnitService,
        private readonly ReviewConditionsService $reviewConditionsService,
        private readonly CreatePaymentIntentService $createPaymentIntentService,
        private readonly ConfirmPaymentService $confirmPaymentService,
        private readonly GetDealService $getDealService,
        private readonly GetDealTimelineService $getDealTimelineService,
    ) {
    }

    public function show(int $id): DealResource
    {
        $deal = $this->getDealService->get($id);

        return DealResource::make($deal);
    }

    public function timeline(int $id): AnonymousResourceCollection
    {
        return DealEventResource::collection($this->getDealTimelineService->get($id));
    }

    public function store(CreateDealRequest $request): JsonResponse
    {
        $sessionToken = $request->header('X-Session-Token') ?: (string) Str::uuid();

        $deal = $this->createDealService->create($request->validated('unitId'), $sessionToken)
            ->load('unit');

        return DealResource::make($deal)
            ->response()
            ->setStatusCode(201)
            ->header('X-Session-Token', $sessionToken);
    }

    public function lock(int $id): DealResource
    {
        $deal = $this->lockUnitService->lock($id)->load('unit');

        return DealResource::make($deal);
    }

    public function reviewConditions(int $id): DealResource
    {
        $deal = $this->reviewConditionsService->review($id)->load('unit');

        return DealResource::make($deal);
    }

    public function paymentIntent(int $id): DealResource
    {
        $deal = $this->createPaymentIntentService->create($id)->load(['unit', 'payment']);

        return DealResource::make($deal);
    }

    public function confirmPayment(int $id, ConfirmPaymentRequest $request): DealResource
    {
        $deal = $this->confirmPaymentService
            ->confirm($id, $request->validated('idempotencyKey'))
            ->load(['unit', 'payment']);

        return DealResource::make($deal);
    }
}
