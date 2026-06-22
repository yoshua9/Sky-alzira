<?php

namespace App\Services\PaymentPlan;

use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Calculates the EUR amount for each step of the promotion's payment plan for a
 * given unit price, per the rules fixed in CLAUDE.md (fixed / percent_of_price /
 * minusReservation / deferred installments). Step templates (id, name, when,
 * description, amount type...) are read straight from the same dataset file
 * UnitSeeder uses, instead of duplicating them by hand into a config file — there is
 * exactly one promotion/payment plan in this dataset, and copying its steps into a
 * second place would just be another spot for the two to drift apart.
 */
class PaymentPlanCalculator
{
    private readonly array $stepTemplates;

    public function __construct()
    {
        $dataset = json_decode(
            File::get(database_path('seeders/data/sky-alzira.json')),
            associative: true,
        );

        $this->stepTemplates = $dataset['paymentPlan']['steps'];
    }

    /**
     * @return array<int, array{
     *     id: string, name: string, when: string, description: ?string,
     *     extraFees: ?string, amountEur: float, count: ?int, frequency: ?string,
     *     installmentAmountEur: ?float,
     * }>
     */
    public function calculateFor(float $askingPriceEur): array
    {
        $reservationAmount = $this->amountForStep($this->findStepTemplate('reservation'), $askingPriceEur, 0.0);

        return array_map(
            fn (array $step) => $this->presentStep($step, $askingPriceEur, $reservationAmount),
            $this->stepTemplates,
        );
    }

    private function presentStep(array $step, float $askingPriceEur, float $reservationAmount): array
    {
        $amount = $this->amountForStep($step, $askingPriceEur, $reservationAmount);
        $count = $step['count'] ?? null;

        return [
            'id' => $step['id'],
            'name' => $step['name'],
            'when' => $step['when'],
            'description' => $step['description'] ?? null,
            'extraFees' => $step['extraFees'] ?? null,
            'amountEur' => round($amount, 2),
            'count' => $count,
            'frequency' => $step['frequency'] ?? null,
            'installmentAmountEur' => $count ? round($amount / $count, 2) : null,
        ];
    }

    private function amountForStep(array $step, float $askingPriceEur, float $reservationAmount): float
    {
        $amount = $step['amount'];

        if ($amount['type'] === 'fixed') {
            return (float) $amount['valueEUR'];
        }

        $value = $askingPriceEur * $amount['percent'] / 100;

        if (! empty($amount['minusReservation'])) {
            $value -= $reservationAmount;
        }

        return $value;
    }

    private function findStepTemplate(string $id): array
    {
        foreach ($this->stepTemplates as $step) {
            if ($step['id'] === $id) {
                return $step;
            }
        }

        throw new RuntimeException("Payment plan step not found in dataset: {$id}");
    }
}
