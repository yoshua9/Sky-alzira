<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Deal
 */
class DealResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'unitId' => $this->unit->unit_id,
            'status' => $this->status,
            'termsReviewedAt' => $this->terms_reviewed_at?->toIso8601String(),
            // The TTL lives on the unit row, not the deal — exposed here because the
            // frontend's lock-confirmation step needs it for the countdown and has
            // no reason to know that's where it's actually stored.
            'lockedUntil' => $this->unit->locked_until?->toIso8601String(),
            'sessionToken' => $this->session_token,
            // Only present when the controller eager-loaded it (payment-intent,
            // confirm-payment) — avoids an N+1 on endpoints that don't need it.
            'payment' => $this->whenLoaded('payment', fn () => [
                'status' => $this->payment->status,
                'amountEur' => (float) $this->payment->amount_eur,
            ]),
            'documents' => $this->whenLoaded('documents', fn () => DealDocumentResource::collection($this->documents)),
        ];
    }
}
