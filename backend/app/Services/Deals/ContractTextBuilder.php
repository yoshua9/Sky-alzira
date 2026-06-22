<?php

namespace App\Services\Deals;

use App\Models\Deal;
use App\Models\Unit;
use App\Services\PaymentPlan\PaymentPlanCalculator;

/**
 * Shared by GenerateContractDraftService and GenerateFinalContractService. Lorem
 * Ipsum filler is fine as legal boilerplate (CLAUDE.md: "no hace falta un contrato
 * legal real"), but the data the user actually cares about — which unit, what
 * price, what the payment plan really comes out to — is real, calculated from the
 * same PaymentPlanCalculator GetUnitDetails uses, not copy-pasted placeholder
 * numbers.
 */
class ContractTextBuilder
{
    public function __construct(
        private readonly PaymentPlanCalculator $paymentPlanCalculator,
    ) {
    }

    public function build(Unit $unit, Deal $deal, bool $isFinal): string
    {
        $paymentPlan = $this->paymentPlanCalculator->calculateFor((float) $unit->asking_price_eur);
        $planLines = implode("\n", array_map(
            fn (array $step) => $this->formatPlanLine($step),
            $paymentPlan,
        ));

        $heading = $isFinal
            ? "CONTRATO DE RESERVA — VERSIÓN FINAL\n(Documento firmado electrónicamente)"
            : "CONTRATO DE RESERVA — BORRADOR\n(Sujeto a revisión, no firmado)";

        $signatureLine = $isFinal
            ? "\nFirmado electrónicamente el ".now()->format('d/m/Y').' a las '.now()->format('H:i')."h.\n"
            : '';

        return <<<TEXT
        {$heading}

        Promoción: Sky Alzira — Tulell, Alzira (Valencia)
        Unidad: {$unit->unit_id} — Planta {$unit->floor}, Puerta {$unit->door}, {$unit->area_m2} m²
        Deal de referencia: #{$deal->id}
        Precio de venta: {$this->formatEur((float) $unit->asking_price_eur)}

        Lorem ipsum dolor sit amet, consectetur adipiscing elit. Las partes,
        de mutuo acuerdo, formalizan la reserva de la unidad descrita conforme
        a las condiciones generales de la promoción y al plan de pagos
        detallado a continuación. Sed do eiusmod tempor incididunt ut labore
        et dolore magna aliqua.

        PLAN DE PAGOS:
        {$planLines}

        Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris
        nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in
        reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla
        pariatur excepteur sint occaecat cupidatat non proident.
        {$signatureLine}
        TEXT;
    }

    private function formatPlanLine(array $step): string
    {
        $line = sprintf('  · %s (%s): %s', $step['name'], $step['when'], $this->formatEur($step['amountEur']));

        if ($step['installmentAmountEur']) {
            $line .= sprintf(' — %d cuotas de %s', $step['count'], $this->formatEur($step['installmentAmountEur']));
        }

        return $line;
    }

    private function formatEur(float $amount): string
    {
        return number_format($amount, 0, ',', '.').' €';
    }
}
