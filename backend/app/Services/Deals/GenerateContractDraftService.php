<?php

namespace App\Services\Deals;

use App\Exceptions\TransactionalPreconditionException;
use App\Models\Deal;
use App\Models\DealDocument;
use App\Models\DealEvent;

/**
 * Backs the GenerateContractDraft copilot tool and POST /api/deals/{id}/contract-draft.
 * Explicitly repeatable (docs/spec.md): no state change, no uniqueness constraint —
 * every call creates a new contract_draft row, unlike contract-final/receipt.
 */
class GenerateContractDraftService
{
    public function __construct(
        private readonly ContractTextBuilder $contractTextBuilder,
    ) {
    }

    /**
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException if dealId doesn't exist
     * @throws TransactionalPreconditionException if the deal isn't paid yet
     */
    public function generate(int $dealId): DealDocument
    {
        $deal = Deal::with('unit')->findOrFail($dealId);

        if (! in_array($deal->status, ['paid', 'contract_ready'], true)) {
            throw new TransactionalPreconditionException(
                "Deal {$deal->id} is not paid yet (current: {$deal->status}).",
                'deal_not_paid',
            );
        }

        $document = DealDocument::create([
            'deal_id' => $deal->id,
            'type' => 'contract_draft',
            'content' => $this->contractTextBuilder->build($deal->unit, $deal, isFinal: false),
        ]);

        DealEvent::create([
            'session_token' => $deal->session_token,
            'deal_id' => $deal->id,
            'tool_name' => 'GenerateContractDraft',
            'input' => ['dealId' => $deal->id],
            'output' => ['documentId' => $document->id],
        ]);

        return $document;
    }
}
