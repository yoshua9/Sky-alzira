<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchInventoryRequest;
use App\Http\Resources\UnitDetailResource;
use App\Http\Resources\UnitResource;
use App\Services\Inventory\GetUnitDetailsService;
use App\Services\Inventory\SearchInventoryService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UnitController extends Controller
{
    public function __construct(
        private readonly SearchInventoryService $searchInventoryService,
        private readonly GetUnitDetailsService $getUnitDetailsService,
    ) {
    }

    public function index(SearchInventoryRequest $request): AnonymousResourceCollection
    {
        $units = $this->searchInventoryService->search($request->filters());

        return UnitResource::collection($units);
    }

    public function show(string $unitId): UnitDetailResource
    {
        $result = $this->getUnitDetailsService->get($unitId);

        return new UnitDetailResource($result['unit'], $result['paymentPlan']);
    }
}
