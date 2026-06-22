<?php

namespace App\Services\Inventory;

use App\Models\Unit;
use App\Services\PaymentPlan\PaymentPlanCalculator;

/**
 * Backs the GetUnitDetails copilot tool and GET /api/units/{unitId}. Takes the plain
 * unitId string (the tool's actual input), does the lookup itself rather than
 * relying on HTTP route-model binding, so the copilot can call it identically.
 */
class GetUnitDetailsService
{
    public function __construct(
        private readonly PaymentPlanCalculator $paymentPlanCalculator,
    ) {
    }

    /**
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function get(string $unitId): array
    {
        $unit = Unit::where('unit_id', $unitId)->firstOrFail();

        return [
            'unit' => $unit,
            'paymentPlan' => $this->paymentPlanCalculator->calculateFor((float) $unit->asking_price_eur),
        ];
    }
}
