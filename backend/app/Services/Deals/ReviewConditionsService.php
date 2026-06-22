<?php

namespace App\Services\Deals;

use App\Exceptions\TransactionalPreconditionException;
use App\Models\Deal;
use App\Models\DealEvent;
use Illuminate\Support\Facades\DB;

/**
 * Backs the ReviewConditions copilot tool and POST /api/deals/{id}/review-conditions.
 * The 10th tool, additive to CLAUDE.md's 9-tool baseline (docs/spec.md decision):
 * makes "the user actually saw the payment plan before paying" an explicit,
 * auditable fact (deals.terms_reviewed_at) instead of inferring it from deal.status.
 */
class ReviewConditionsService
{
    /**
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException if dealId doesn't exist
     * @throws TransactionalPreconditionException if the deal isn't in locking status
     */
    public function review(int $dealId): Deal
    {
        return DB::transaction(function () use ($dealId) {
            $deal = Deal::lockForUpdate()->findOrFail($dealId);

            if ($deal->status !== 'locking') {
                throw new TransactionalPreconditionException(
                    "Deal {$deal->id} is not in locking status (current: {$deal->status}).",
                    'deal_not_locking',
                );
            }

            $deal->update(['terms_reviewed_at' => now()]);

            DealEvent::create([
                'session_token' => $deal->session_token,
                'deal_id' => $deal->id,
                'tool_name' => 'ReviewConditions',
                'input' => ['dealId' => $deal->id],
                'output' => ['termsReviewedAt' => $deal->terms_reviewed_at->toIso8601String()],
            ]);

            return $deal->refresh();
        });
    }
}
