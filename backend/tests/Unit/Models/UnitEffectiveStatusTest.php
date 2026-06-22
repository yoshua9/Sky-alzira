<?php

namespace Tests\Unit\Models;

use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UnitEffectiveStatusTest extends TestCase
{
    use RefreshDatabase;

    public static function unitScenarios(): array
    {
        return [
            'available stays available' => ['available', null, 'available'],
            'locked with a future TTL stays locked' => ['locked', now()->addMinutes(10), 'locked'],
            'locked with an expired TTL reads as available' => ['locked', now()->subMinutes(1), 'available'],
            'reserved_paid is unaffected by locked_until' => ['reserved_paid', null, 'reserved_paid'],
            'contract_ready is unaffected by locked_until' => ['contract_ready', null, 'contract_ready'],
        ];
    }

    #[DataProvider('unitScenarios')]
    public function test_effective_status_accessor(string $rawStatus, ?\DateTimeInterface $lockedUntil, string $expectedEffectiveStatus): void
    {
        $unit = $this->makeUnit($rawStatus, $lockedUntil);

        $this->assertSame($expectedEffectiveStatus, $unit->effective_status);
        $this->assertSame($expectedEffectiveStatus === 'available', $unit->isEffectivelyAvailable());
    }

    /**
     * The actual safeguard against the accessor and the SQL scope drifting apart:
     * for every scenario, whether a row appears in the effectivelyAvailable() scope
     * must match what the effective_status accessor says about that same row.
     */
    public function test_scope_and_accessor_agree_on_every_scenario(): void
    {
        $unitIds = [];
        foreach (static::unitScenarios() as $name => [$rawStatus, $lockedUntil, $expectedEffectiveStatus]) {
            $unitIds[$name] = $this->makeUnit($rawStatus, $lockedUntil)->id;
        }

        $availableAccordingToScope = Unit::query()
            ->effectivelyAvailable()
            ->pluck('id')
            ->all();

        foreach (static::unitScenarios() as $name => [, , $expectedEffectiveStatus]) {
            $isInScope = in_array($unitIds[$name], $availableAccordingToScope, strict: true);

            $this->assertSame(
                $expectedEffectiveStatus === 'available',
                $isInScope,
                "Scenario '{$name}': scope and accessor disagree on whether the unit is effectively available."
            );
        }
    }

    private function makeUnit(string $status, ?\DateTimeInterface $lockedUntil): Unit
    {
        static $sequence = 0;
        $sequence++;

        return Unit::create([
            'unit_id' => "TEST.{$sequence}",
            'floor' => 1,
            'door' => (string) $sequence,
            'area_m2' => 30,
            'features' => [],
            'asking_price_eur' => 100000,
            'includes_parking' => true,
            'status' => $status,
            'locked_until' => $lockedUntil,
        ]);
    }
}
