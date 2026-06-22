<?php

namespace App\Services\Deals;

use App\Models\Deal;
use App\Models\Unit;

/**
 * Backs the CreateDeal copilot tool and POST /api/deals. Takes plain scalars (no
 * HTTP types) so the copilot can call it identically.
 */
class CreateDealService
{
    /**
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException if unitId doesn't exist
     */
    public function create(string $unitId, string $sessionToken): Deal
    {
        $unit = Unit::where('unit_id', $unitId)->firstOrFail();

        return Deal::create([
            'unit_id' => $unit->id,
            'session_token' => $sessionToken,
            'status' => 'draft',
        ]);
    }
}
