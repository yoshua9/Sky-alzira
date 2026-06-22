<?php

namespace App\Services\Deals\Concerns;

use App\Exceptions\TransactionalPreconditionException;
use App\Models\DealDocument;
use Illuminate\Database\QueryException;

/**
 * Shared by GenerateFinalContractService and IssueReceiptOrInvoiceService — both
 * create a document type capped at one row per deal by the partial unique indexes
 * from milestone 1 (docs/agent-logbook.md #10). Locking the deal row before
 * calling this already prevents the common "double click" race in practice (the
 * second request re-reads the now-`contract_ready`/already-issued state and fails
 * the precondition check before ever reaching this insert) — this is the deeper,
 * DB-level backstop for any path that doesn't go through that lock.
 */
trait CreatesUniqueDealDocument
{
    private const UNIQUE_VIOLATION_SQLSTATE = '23505';

    /**
     * @throws TransactionalPreconditionException if a document of this type already exists for the deal
     */
    protected function createUniqueDealDocument(int $dealId, string $type, string $content): DealDocument
    {
        try {
            return DealDocument::create([
                'deal_id' => $dealId,
                'type' => $type,
                'content' => $content,
            ]);
        } catch (QueryException $e) {
            if ($e->getCode() === self::UNIQUE_VIOLATION_SQLSTATE) {
                throw new TransactionalPreconditionException(
                    "A '{$type}' document already exists for deal {$dealId}.",
                    'document_already_exists',
                );
            }

            throw $e;
        }
    }
}
