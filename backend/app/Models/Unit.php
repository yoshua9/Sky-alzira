<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Unit extends Model
{
    protected $fillable = [
        'unit_id',
        'floor',
        'door',
        'area_m2',
        'features',
        'asking_price_eur',
        'includes_parking',
        'status',
        'locked_until',
        'current_deal_id',
    ];

    protected $casts = [
        'features' => 'array',
        'area_m2' => 'decimal:2',
        'asking_price_eur' => 'decimal:2',
        'includes_parking' => 'boolean',
        'locked_until' => 'datetime',
    ];

    public function currentDeal(): BelongsTo
    {
        return $this->belongsTo(Deal::class, 'current_deal_id');
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }

    /**
     * Lazy TTL resolution (docs/spec.md): a unit whose lock has expired reads as
     * "available" without anything rewriting the row. This is the single source of
     * truth for that rule when a row is already loaded (GetUnitDetails, and LockUnit
     * checking the row it just fetched with lockForUpdate()). The SQL-level twin of
     * this exact condition is scopeEffectivelyAvailable() below — keep both in sync.
     */
    protected function effectiveStatus(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->isLockExpired() ? 'available' : $this->status,
        );
    }

    public function isEffectivelyAvailable(): bool
    {
        return $this->effective_status === 'available';
    }

    /**
     * The inverse-shaped check CreatePaymentIntent (and ConfirmPayment) need: not
     * "is this unit free for anyone," but "is THIS deal's own lock on it still
     * genuinely live" — locked, owned by this exact deal, and not TTL-expired.
     * Re-checked at each later step because the TTL can lapse between LockUnit and
     * a slower client finishing the rest of the flow.
     */
    public function isValidlyLockedBy(int $dealId): bool
    {
        return $this->status === 'locked'
            && $this->current_deal_id === $dealId
            && $this->locked_until !== null
            && $this->locked_until->isFuture();
    }

    private function isLockExpired(): bool
    {
        return $this->status === 'locked'
            && $this->locked_until !== null
            && $this->locked_until->isPast();
    }

    /**
     * SQL-level twin of effectiveStatus() above, for queries that filter/paginate in
     * the database (e.g. SearchInventory) instead of inspecting an already-loaded row.
     */
    public function scopeEffectivelyAvailable(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->where('status', 'available')
                ->orWhere(function (Builder $query) {
                    $query->where('status', 'locked')
                        ->where('locked_until', '<', Carbon::now());
                });
        });
    }
}
