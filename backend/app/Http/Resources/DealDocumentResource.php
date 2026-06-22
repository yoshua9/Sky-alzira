<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\DealDocument
 */
class DealDocumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'dealId' => $this->deal_id,
            'type' => $this->type,
            'content' => $this->content,
            'createdAt' => $this->created_at->toIso8601String(),
        ];
    }
}
