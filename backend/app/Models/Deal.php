<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Deal extends Model
{
    protected $fillable = [
        'unit_id',
        'session_token',
        'status',
        'terms_reviewed_at',
    ];

    protected $casts = [
        'terms_reviewed_at' => 'datetime',
    ];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(DealEvent::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(DealDocument::class);
    }
}
