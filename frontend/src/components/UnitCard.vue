<script setup lang="ts">
import { computed } from 'vue'
import type { Unit } from '../types/unit'
import StatusBadge from './StatusBadge.vue'

const props = defineProps<{ unit: Unit }>()

const featureLabels: Record<string, string> = {
  ascensor: 'Ascensor',
  terraza: 'Terraza',
  balcon: 'Balcón',
}

const priceFormatted = computed(() =>
  new Intl.NumberFormat('es-ES', { style: 'currency', currency: 'EUR', maximumFractionDigits: 0 }).format(
    props.unit.askingPriceEur,
  ),
)
</script>

<template>
  <RouterLink
    :to="{ name: 'unit-detail', params: { unitId: unit.unitId } }"
    class="group block overflow-hidden rounded-2xl border border-border bg-white transition-shadow hover:shadow-lg"
  >
    <!-- No real photos exist for a precommercialization promotion — this gradient
         placeholder stands in for one, with the unit's own door number as the
         visual anchor instead of a stock image. -->
    <div
      class="relative flex h-48 items-end justify-between bg-gradient-to-b from-[#f1e4cf] to-[#d8b488] p-4"
    >
      <span class="inline-flex items-center gap-1.5 self-start rounded-full bg-white/90 px-3 py-1 text-xs font-medium text-ink">
        <span class="size-1.5 rounded-full bg-accent" />
        Planta {{ unit.floor }}
      </span>
      <span class="absolute right-4 top-4">
        <StatusBadge :status="unit.effectiveStatus" />
      </span>
      <span class="font-display text-6xl font-bold leading-none text-ink/80">{{ unit.door }}</span>
    </div>

    <div class="p-5">
      <div class="mb-3 flex items-baseline justify-between gap-3">
        <p class="font-display text-lg font-semibold text-ink">Estudio {{ unit.unitId }}</p>
        <p class="text-sm text-muted">{{ unit.areaM2 }} m²</p>
      </div>

      <ul class="mb-4 flex flex-wrap gap-2 text-xs text-muted">
        <li v-for="feature in unit.features" :key="feature" class="rounded-full bg-panel px-2.5 py-1">
          {{ featureLabels[feature] ?? feature }}
        </li>
        <li v-if="unit.includesParking" class="rounded-full bg-panel px-2.5 py-1">Parking</li>
      </ul>

      <div class="border-t border-border pt-3">
        <p class="text-xs uppercase tracking-wide text-muted">Desde</p>
        <p class="font-display text-xl font-bold text-accent">{{ priceFormatted }}</p>
      </div>
    </div>
  </RouterLink>
</template>
