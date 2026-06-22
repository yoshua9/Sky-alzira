<?php

namespace App\Services\Deals;

use App\Exceptions\TransactionalPreconditionException;
use App\Models\Deal;
use App\Models\DealEvent;
use App\Models\Payment;
use App\Models\Unit;
use App\Services\PaymentPlan\PaymentPlanCalculator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Backs the CreatePaymentIntent copilot tool and POST /api/deals/{id}/payment-intent.
 * Same lock-ordering discipline as LockUnit (deal row, then unit row, one
 * transaction), because this re-checks the unit's lock the same way LockUnit
 * established it — the TTL can lapse between ReviewConditions and this call.
 */
class CreatePaymentIntentService
{
    public function __construct(
        private readonly PaymentPlanCalculator $paymentPlanCalculator,
    ) {
    }

    /**
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException if dealId doesn't exist
     * @throws TransactionalPreconditionException on any unmet precondition
     */
    public function create(int $dealId): Deal
    {
        return DB::transaction(function () use ($dealId) {
            $deal = Deal::lockForUpdate()->findOrFail($dealId);

            if ($deal->status !== 'locking') {
                throw new TransactionalPreconditionException(
                    "Deal {$deal->id} is not in locking status (current: {$deal->status}).",
                    'deal_not_locking',
                );
            }

            if ($deal->terms_reviewed_at === null) {
                throw new TransactionalPreconditionException(
                    "Deal {$deal->id} has not reviewed conditions yet.",
                    'conditions_not_reviewed',
                );
            }

            $unit = Unit::lockForUpdate()->findOrFail($deal->unit_id);

            if (! $unit->isValidlyLockedBy($deal->id)) {
                throw new TransactionalPreconditionException(
                    "The lock on unit {$unit->unit_id} is no longer valid for deal {$deal->id}.",
                    'unit_lock_no_longer_valid',
                );
            }

            // Reservation amount comes from the same calculator GetUnitDetails uses,
            // not a second hardcoded "6000" — even though the reservation step is a
            // flat fee today, deriving it keeps this in sync if that rule ever changes.
            $reservationAmount = collect($this->paymentPlanCalculator->calculateFor((float) $unit->asking_price_eur))
                ->firstWhere('id', 'reservation')['amountEur'];

            $payment = Payment::create([
                'deal_id' => $deal->id,
                'status' => 'pending',
                'amount_eur' => $reservationAmount,
                'provider_ref' => 'mock_pi_'.Str::uuid(),
            ]);

            $deal->update(['status' => 'payment_pending']);

            DealEvent::create([
                'session_token' => $deal->session_token,
                'deal_id' => $deal->id,
                'tool_name' => 'CreatePaymentIntent',
                'input' => ['dealId' => $deal->id],
                'output' => [
                    'paymentId' => $payment->id,
                    'amountEur' => (float) $payment->amount_eur,
                    'providerRef' => $payment->provider_ref,
                ],
            ]);

            return $deal->refresh();
        });
    }
}
