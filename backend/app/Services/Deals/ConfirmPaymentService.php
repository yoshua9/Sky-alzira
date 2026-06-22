<?php

namespace App\Services\Deals;

use App\Exceptions\TransactionalPreconditionException;
use App\Models\Deal;
use App\Models\DealEvent;
use App\Models\Payment;
use App\Models\Unit;
use Illuminate\Support\Facades\DB;

/**
 * Backs the ConfirmPayment copilot tool and POST /api/deals/{id}/confirm-payment.
 * Same lock-ordering discipline as LockUnit (deal row, then unit row, one
 * transaction).
 *
 * Idempotency rule (docs/spec.md, confirmed with the user): looked up by deal_id
 * (unique per deal in this scope). If the payment already succeeded, the SAME
 * idempotencyKey replays the cached result with no further side effects; a
 * DIFFERENT key is rejected with 409, since silently accepting it could mask a
 * confused client retrying a completed payment under a new reference. If the
 * payment is still pending, this call completes it for the first time.
 */
class ConfirmPaymentService
{
    /**
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException if dealId doesn't exist
     * @throws TransactionalPreconditionException on any unmet precondition
     */
    public function confirm(int $dealId, string $idempotencyKey): Deal
    {
        return DB::transaction(function () use ($dealId, $idempotencyKey) {
            $deal = Deal::lockForUpdate()->findOrFail($dealId);
            $unit = Unit::lockForUpdate()->findOrFail($deal->unit_id);
            $payment = Payment::where('deal_id', $deal->id)->lockForUpdate()->first();

            if (! $payment) {
                throw new TransactionalPreconditionException(
                    "Deal {$deal->id} has no payment intent yet.",
                    'payment_not_initialized',
                );
            }

            // Idempotent replay/mismatch is checked BEFORE the deal-status gate
            // below on purpose: after a successful confirmation, deal.status is
            // "paid", not "payment_pending" — exactly when a legitimate retry (the
            // client never saw the first response) is most likely to arrive. Gating
            // on deal.status first would reject that retry as a generic
            // precondition violation instead of replaying the cached result.
            if ($payment->status === 'succeeded') {
                if ($payment->idempotency_key === $idempotencyKey) {
                    return $deal->load('payment');
                }

                throw new TransactionalPreconditionException(
                    "Payment for deal {$deal->id} already succeeded with a different idempotency key.",
                    'idempotency_key_mismatch',
                );
            }

            if ($deal->status !== 'payment_pending') {
                throw new TransactionalPreconditionException(
                    "Deal {$deal->id} is not in payment_pending status (current: {$deal->status}).",
                    'deal_not_payment_pending',
                );
            }

            // Not requested explicitly, but required for correctness: without this,
            // a deal whose lock lapsed and was then legitimately claimed by a
            // DIFFERENT deal could complete its stale payment and overwrite that
            // other deal's lock — the same class of bug the concurrency test
            // guards against, just reachable from a later step in the flow.
            if (! $unit->isValidlyLockedBy($deal->id)) {
                throw new TransactionalPreconditionException(
                    "The lock on unit {$unit->unit_id} is no longer valid for deal {$deal->id}.",
                    'unit_lock_no_longer_valid',
                );
            }

            $payment->update([
                'status' => 'succeeded',
                'idempotency_key' => $idempotencyKey,
            ]);

            $deal->update(['status' => 'paid']);

            $unit->update([
                'status' => 'reserved_paid',
                'locked_until' => null,
            ]);

            DealEvent::create([
                'session_token' => $deal->session_token,
                'deal_id' => $deal->id,
                'tool_name' => 'ConfirmPayment',
                'input' => ['dealId' => $deal->id],
                'output' => [
                    'paymentId' => $payment->id,
                    'amountEur' => (float) $payment->amount_eur,
                    'unitId' => $unit->unit_id,
                    'unitStatus' => 'reserved_paid',
                ],
            ]);

            return $deal->refresh()->load('payment');
        });
    }
}
