<?php

namespace App\Services\Deals;

use App\Exceptions\TransactionalPreconditionException;
use App\Models\Deal;
use App\Models\DealDocument;
use App\Models\DealEvent;
use App\Services\Deals\Concerns\CreatesUniqueDealDocument;
use Illuminate\Support\Facades\DB;

/**
 * Backs the IssueReceiptOrInvoice copilot tool and POST /api/deals/{id}/receipt.
 * No state change — eligible for both `paid` and `contract_ready` deals. Still
 * locks the deal row before checking, purely to serialize two near-simultaneous
 * issue attempts deterministically; the actual race protection is the partial
 * unique index (same pattern as GenerateFinalContractService).
 */
class IssueReceiptOrInvoiceService
{
    use CreatesUniqueDealDocument;

    /**
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException if dealId doesn't exist
     * @throws TransactionalPreconditionException if the deal hasn't paid, or a receipt already exists
     */
    public function generate(int $dealId): DealDocument
    {
        return DB::transaction(function () use ($dealId) {
            $deal = Deal::lockForUpdate()->with(['unit', 'payment'])->findOrFail($dealId);

            if (! in_array($deal->status, ['paid', 'contract_ready'], true)) {
                throw new TransactionalPreconditionException(
                    "Deal {$deal->id} is not eligible for a receipt yet (current: {$deal->status}).",
                    'deal_not_eligible_for_receipt',
                );
            }

            $document = $this->createUniqueDealDocument($deal->id, 'receipt', $this->buildContent($deal));

            DealEvent::create([
                'session_token' => $deal->session_token,
                'deal_id' => $deal->id,
                'tool_name' => 'IssueReceiptOrInvoice',
                'input' => ['dealId' => $deal->id],
                'output' => ['documentId' => $document->id],
            ]);

            return $document;
        });
    }

    private function buildContent(Deal $deal): string
    {
        $payment = $deal->payment;
        $unit = $deal->unit;
        $amount = number_format((float) $payment->amount_eur, 2, ',', '.').' €';
        $paidAt = $payment->updated_at->format('d/m/Y H:i');

        return <<<TEXT
        RECIBO DE PAGO
        Sky Alzira — Tulell, Alzira (Valencia)

        Unidad: {$unit->unit_id} (Planta {$unit->floor}, Puerta {$unit->door})
        Deal de referencia: #{$deal->id}
        Concepto: Reserva — pago a cuenta del precio de compra
        Importe pagado: {$amount}
        Fecha de pago: {$paidAt}
        Referencia de pago: {$payment->provider_ref}

        Este recibo confirma la recepción del pago indicado, correspondiente
        al paso "Reserva" del plan de pagos de esta unidad. El resto de pasos
        (CPCV, cuotas aplazadas y cierre) se detallan en el contrato de
        reserva de esta promoción.
        TEXT;
    }
}
