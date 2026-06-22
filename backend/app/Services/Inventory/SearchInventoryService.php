<?php

namespace App\Services\Inventory;

use App\Models\Unit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Backs the SearchInventory copilot tool and GET /api/units. Takes plain filter
 * values (no HTTP/Form Request types) so the copilot can call it the same way the
 * controller does, per docs/spec.md.
 */
class SearchInventoryService
{
    /**
     * @param array{
     *     floor?: ?int, min_area?: ?float, max_area?: ?float,
     *     min_price?: ?float, max_price?: ?float, parking?: ?bool,
     *     available_only?: bool, features?: string[],
     * } $filters
     */
    public function search(array $filters): Collection
    {
        $query = Unit::query();

        if (! empty($filters['available_only'])) {
            $query->effectivelyAvailable();
        }

        if (isset($filters['floor'])) {
            $query->where('floor', $filters['floor']);
        }

        if (isset($filters['min_area'])) {
            $query->where('area_m2', '>=', $filters['min_area']);
        }

        if (isset($filters['max_area'])) {
            $query->where('area_m2', '<=', $filters['max_area']);
        }

        if (isset($filters['min_price'])) {
            $query->where('asking_price_eur', '>=', $filters['min_price']);
        }

        if (isset($filters['max_price'])) {
            $query->where('asking_price_eur', '<=', $filters['max_price']);
        }

        if (isset($filters['parking'])) {
            $query->where('includes_parking', $filters['parking']);
        }

        // OR semantics: checking both "terraza" and "balcon" broadens the result set
        // (any unit with at least one of the requested features), matching how
        // amenity checkboxes conventionally behave in real estate listings.
        if (! empty($filters['features'])) {
            $query->where(function (Builder $query) use ($filters) {
                foreach ($filters['features'] as $feature) {
                    $query->orWhereJsonContains('features', $feature);
                }
            });
        }

        return $query->orderBy('unit_id')->get();
    }
}
