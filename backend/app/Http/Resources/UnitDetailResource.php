<?php

namespace App\Http\Resources;

use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UnitDetailResource extends JsonResource
{
    public function __construct(Unit $unit, private readonly array $paymentPlan)
    {
        parent::__construct($unit);
    }

    public function toArray(Request $request): array
    {
        return [
            ...(new UnitResource($this->resource))->toArray($request),
            'paymentPlan' => $this->paymentPlan,
        ];
    }
}
