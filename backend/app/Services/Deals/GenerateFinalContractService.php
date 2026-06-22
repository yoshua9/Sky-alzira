<?php

namespace App\Services\Deals;

use App\Exceptions\TransactionalPreconditionException;
use App\Models\Deal;
use App\Models\DealDocument;
use App\Models\DealEvent;
use App\Models\Unit;
use App\Services\Deals\Concerns\CreatesUniqueDealDocument;
use Illuminate\Support\Facades\DB;

/**
 * Backs the GenerateFinalContract copilot tool and POST /api/deals/{id}/contract-final.
 * Creating the contract_final row IS the signing event (docs/spec.md) — there is no
 * separate "signature" action or timestamp; the row's existence is the signature.
 * Same lock-ordering discipline as LockUnit/ConfirmPayment (deal row, then unit row,
 * one transaction).
 */
class GenerateFinalContractService
{
    use CreatesUniqueDealDocument;

    public function __construct(
        private readonly ContractTextBuilder $contractTextBuilder,
    ) {
    }

    /**
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException if dealId doesn't exist
     * @throws TransactionalPreconditionException if the deal isn't paid, or a final contract already exists
     */
    public function generate(int $dealId): DealDocument
    {
        return DB::transaction(function () use ($dealId) {
            $deal = Deal::lockForUpdate()->findOrFail($dealId);

            if ($deal->status !== 'paid') {
                throw new TransactionalPreconditionException(
                    "Deal {$deal->id} is not paid yet (current: {$deal->status}).",
                    'deal_not_paid',
                );
            }

            $unit = Unit::lockForUpdate()->findOrFail($deal->unit_id);

            $content = $this->contractTextBuilder->build($unit, $deal, isFinal: true);
            $document = $this->createUniqueDealDocument($deal->id, 'contract_final', $content);

            $deal->update(['status' => 'contract_ready']);
            $unit->update(['status' => 'contract_ready']);

            DealEvent::create([
                'session_token' => $deal->session_token,
                'deal_id' => $deal->id,
                'tool_name' => 'GenerateFinalContract',
                'input' => ['dealId' => $deal->id],
                'output' => [
                    'documentId' => $document->id,
                    'unitId' => $unit->unit_id,
                    'unitStatus' => 'contract_ready',
                ],
            ]);

            return $document;
        });
    }
}
