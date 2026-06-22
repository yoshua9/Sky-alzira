<?php

namespace App\Services\Deals;

use App\Exceptions\TransactionalPreconditionException;
use App\Models\Deal;
use App\Models\DealEvent;
use App\Models\Unit;
use Illuminate\Support\Facades\DB;

/**
 * Backs the LockUnit copilot tool and POST /api/deals/{id}/lock. This is the
 * no-double-booking core (docs/spec.md, CLAUDE.md hard rule #1): the row that
 * decides availability is locked with SELECT ... FOR UPDATE inside a single DB
 * transaction, and isEffectivelyAvailable() is evaluated on THAT freshly-locked
 * row — never on a value read before the lock was acquired — so a concurrent
 * request can never see a stale "available" snapshot.
 */
class LockUnitService
{
    /**
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException if dealId doesn't exist
     * @throws TransactionalPreconditionException if the deal isn't in draft, or the unit isn't available
     */
    public function lock(int $dealId): Deal
    {
        return DB::transaction(function () use ($dealId) {
            // Lock the deal row first, then the unit row, in that fixed order —
            // consistent lock ordering across the codebase avoids deadlocks between
            // endpoints that need to touch both rows.
            $deal = Deal::lockForUpdate()->findOrFail($dealId);

            if ($deal->status !== 'draft') {
                throw new TransactionalPreconditionException(
                    "Deal {$deal->id} is not in draft status (current: {$deal->status}).",
                    'deal_not_in_draft',
                );
            }

            $unit = Unit::lockForUpdate()->findOrFail($deal->unit_id);

            if (! $unit->isEffectivelyAvailable()) {
                throw new TransactionalPreconditionException(
                    "Unit {$unit->unit_id} is not available (effective status: {$unit->effective_status}).",
                    'unit_not_available',
                );
            }

            $lockedUntil = now()->addMinutes(config('units.lock_ttl_minutes'));

            $unit->update([
                'status' => 'locked',
                'locked_until' => $lockedUntil,
                'current_deal_id' => $deal->id,
            ]);

            $deal->update(['status' => 'locking']);

            DealEvent::create([
                'session_token' => $deal->session_token,
                'deal_id' => $deal->id,
                'tool_name' => 'LockUnit',
                'input' => ['dealId' => $deal->id],
                'output' => [
                    'unitId' => $unit->unit_id,
                    'unitStatus' => 'locked',
                    'lockedUntil' => $lockedUntil->toIso8601String(),
                ],
            ]);

            return $deal->refresh();
        });
    }
}
