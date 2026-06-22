<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DealEvent extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'session_token',
        'deal_id',
        'tool_name',
        'input',
        'output',
    ];

    protected $casts = [
        'input' => 'array',
        'output' => 'array',
    ];

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }
}
