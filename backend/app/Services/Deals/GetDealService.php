<?php

namespace App\Services\Deals;

use App\Models\Deal;

/**
 * Backs GET /api/deals/{id} — the frontend's only source of truth for a deal's
 * current state. Not one of CLAUDE.md's 9 baseline tools, but the same plain
 * input/no-HTTP-types pattern in case the copilot ever needs a "what's the status
 * of this deal" read of its own.
 */
class GetDealService
{
    /**
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException if dealId doesn't exist
     */
    public function get(int $dealId): Deal
    {
        return Deal::with(['unit', 'payment', 'documents'])->findOrFail($dealId);
    }
}
