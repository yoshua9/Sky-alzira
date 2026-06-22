<script setup lang="ts">
import type { PaymentPlanStep } from '../types/unit'

defineProps<{ steps: PaymentPlanStep[] }>()

const currency = new Intl.NumberFormat('es-ES', {
  style: 'currency',
  currency: 'EUR',
  maximumFractionDigits: 0,
})
</script>

<template>
  <div class="overflow-hidden rounded-lg border border-border">
    <table class="w-full text-left text-sm">
      <thead class="bg-panel text-muted">
        <tr>
          <th class="px-4 py-2">Paso</th>
          <th class="px-4 py-2">Cuándo</th>
          <th class="px-4 py-2 text-right">Importe</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="step in steps" :key="step.id" class="border-t border-border">
          <td class="px-4 py-3">
            <p class="font-medium text-ink">{{ step.name }}</p>
            <p v-if="step.description" class="text-xs text-muted">{{ step.description }}</p>
            <!-- extraFees is a free-text disclaimer from the source dataset, not a
                 number — rendering it bare (no label) reads as an unexplained
                 colored fragment. "Aviso:" frames it as what it is. -->
            <p v-if="step.extraFees" class="mt-1 text-xs text-status-locked-text">
              <span class="font-semibold">Aviso:</span> {{ step.extraFees }}
            </p>
          </td>
          <td class="px-4 py-3 text-muted">{{ step.when }}</td>
          <td class="px-4 py-3 text-right">
            <p class="font-medium text-ink">{{ currency.format(step.amountEur) }}</p>
            <p v-if="step.installmentAmountEur" class="text-xs text-muted">
              {{ step.count }} cuotas de {{ currency.format(step.installmentAmountEur) }}
            </p>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
