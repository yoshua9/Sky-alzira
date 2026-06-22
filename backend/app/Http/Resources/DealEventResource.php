<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\DealEvent
 */
class DealEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'toolName' => $this->tool_name,
            'input' => $this->input,
            'output' => $this->output,
            'createdAt' => $this->created_at->toIso8601String(),
        ];
    }
}
