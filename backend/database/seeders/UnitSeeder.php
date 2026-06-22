<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class UnitSeeder extends Seeder
{
    /**
     * Source dataset's commercial status namespace ("blocked" = pre-marketing in
     * habitacion.com's system) is not our transactional state machine — see
     * docs/spec.md and CLAUDE.md for the mapping rule. By default every "blocked"
     * unit maps to "available" so the listing is usable from first boot.
     *
     * A few units are deliberately pinned to other states below so the listing shows
     * state variety without running the full lock/payment flow first. Units chosen
     * explicitly (not randomly) so the demo is reproducible:
     *
     * - P04.06: pinned to "locked", with locked_until ~10 minutes in the future
     *   (inside the default 15-minute TTL) so it reads as actively locked right after
     *   seeding. Picked because it's a larger, higher-tier unit (48.65 m², terrace) —
     *   a plausible "someone is mid-checkout on the good unit" demo moment.
     * - P05.08 and P04.12: pinned to "reserved_paid". One per floor (5 and 4) and one
     *   with a terrace, one with a balcony, so the listing's status/feature filters
     *   both have something to show beyond "available" on first load.
     *
     * No backing `deals`/`payments` rows are created for these three exceptions:
     * per CLAUDE.md, the seed only establishes the initial display state — real deal
     * records are created once the transactional flow actually runs against a unit.
     * `current_deal_id` stays null here by design, not by oversight.
     */
    private const LOCKED_UNIT_ID = 'P04.06';

    private const RESERVED_PAID_UNIT_IDS = ['P05.08', 'P04.12'];

    public function run(): void
    {
        // Idempotent on purpose: docker-compose's entrypoint runs `migrate --seed`
        // on every container start (not just the first), and unit_id has a unique
        // constraint — re-seeding into an already-populated table would otherwise
        // fail with a duplicate-key error on the second `docker compose up`.
        if (Unit::query()->exists()) {
            return;
        }

        $path = database_path('seeders/data/sky-alzira.json');
        $dataset = json_decode(File::get($path), associative: true);

        foreach ($dataset['units'] as $unit) {
            [$status, $lockedUntil] = match ($unit['unitId']) {
                self::LOCKED_UNIT_ID => ['locked', now()->addMinutes(10)],
                default => in_array($unit['unitId'], self::RESERVED_PAID_UNIT_IDS, strict: true)
                    ? ['reserved_paid', null]
                    : ['available', null],
            };

            Unit::create([
                'unit_id' => $unit['unitId'],
                'floor' => $unit['floor'],
                'door' => $unit['door'],
                'area_m2' => $unit['areaM2'],
                'features' => $unit['features'],
                'asking_price_eur' => $unit['askingPriceEUR'],
                'includes_parking' => $unit['includesParking'],
                'status' => $status,
                'locked_until' => $lockedUntil,
            ]);
        }
    }
}
