<?php

namespace App\Services\Deals;

use App\Models\Deal;
use App\Models\DealEvent;
use Illuminate\Database\Eloquent\Collection;

/**
 * Backs GET /api/deals/{id}/timeline. Deal-scoped for now (docs/spec.md), even
 * though deal_events.session_token (indexed since milestone 1) would just as
 * happily answer "every event for this browser session, including the
 * SearchInventory/GetUnitDetails calls that happened before any deal existed" —
 * that's a different, broader query this endpoint doesn't attempt.
 */
class GetDealTimelineService
{
    /**
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException if dealId doesn't exist
     */
    public function get(int $dealId): Collection
    {
        Deal::findOrFail($dealId);

        return DealEvent::where('deal_id', $dealId)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }
}
