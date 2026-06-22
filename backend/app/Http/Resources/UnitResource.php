<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Unit
 */
class UnitResource extends JsonResource
{
    /**
     * camelCase keys (unitId, areaM2, askingPriceEur...) deliberately mirror the
     * source dataset's own field naming and the Vue/TS frontend's conventions,
     * rather than Laravel's snake_case DB-column convention.
     */
    public function toArray(Request $request): array
    {
        return [
            'unitId' => $this->unit_id,
            'floor' => $this->floor,
            'door' => $this->door,
            'areaM2' => (float) $this->area_m2,
            'features' => $this->features,
            'askingPriceEur' => (float) $this->asking_price_eur,
            'includesParking' => $this->includes_parking,
            // Never the raw `status` column — always the lazy-TTL-resolved value.
            'effectiveStatus' => $this->effective_status,
        ];
    }
}
