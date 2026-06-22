<script setup lang="ts">
import type { UnitSearchFilters } from '../types/unit'

const props = defineProps<{
  modelValue: UnitSearchFilters
  availableFloors: number[]
}>()

const emit = defineEmits<{
  'update:modelValue': [value: UnitSearchFilters]
}>()

function update<K extends keyof UnitSearchFilters>(key: K, value: UnitSearchFilters[K]) {
  emit('update:modelValue', { ...props.modelValue, [key]: value })
}

function toggleFeature(feature: string) {
  const current = props.modelValue.features ?? []
  const next = current.includes(feature) ? current.filter((f) => f !== feature) : [...current, feature]
  update('features', next.length ? next : undefined)
}

function onNumberInput(key: 'minArea' | 'maxArea' | 'minPrice' | 'maxPrice', raw: string) {
  update(key, raw === '' ? undefined : Number(raw))
}

// Only terraza/balcon are exposed as filters (CLAUDE.md): every unit in this
// promotion already has ascensor, so a filter on it could never narrow anything.
const FEATURES = [
  { value: 'terraza', label: 'Terraza' },
  { value: 'balcon', label: 'Balcón' },
]

const pillBase = 'rounded-full px-3 py-1.5 text-sm font-medium transition-colors'
const pillActive = `${pillBase} bg-accent text-white`
const pillInactive = `${pillBase} bg-white text-ink hover:bg-panel`
// flex-1 + min-w-0 instead of a fixed width: on a narrow phone two side-by-side
// number inputs with a fixed w-20/w-28 could overflow their grid cell; letting
// them share the row's available space instead keeps the "min – max" pair intact
// at any viewport width.
const rangeInput = 'min-w-0 flex-1 rounded-lg border border-border bg-white px-3 py-1.5 text-sm text-ink'
</script>

<template>
  <div class="rounded-xl bg-panel p-4 sm:p-6">
    <div class="grid grid-cols-1 gap-x-8 gap-y-6 sm:grid-cols-2">
      <div class="flex flex-col gap-2">
        <span class="text-xs font-medium uppercase tracking-wide text-muted">Planta</span>
        <div class="flex flex-wrap gap-2">
          <button
            type="button"
            :class="modelValue.floor === undefined ? pillActive : pillInactive"
            @click="update('floor', undefined)"
          >
            Todas
          </button>
          <button
            v-for="floor in availableFloors"
            :key="floor"
            type="button"
            :class="modelValue.floor === floor ? pillActive : pillInactive"
            @click="update('floor', floor)"
          >
            Planta {{ floor }}
          </button>
        </div>
      </div>

      <div class="flex flex-col gap-2">
        <span class="text-xs font-medium uppercase tracking-wide text-muted">Área (m²)</span>
        <div class="flex items-center gap-2">
          <input
            type="number"
            min="0"
            placeholder="30"
            :class="rangeInput"
            :value="modelValue.minArea ?? ''"
            @input="onNumberInput('minArea', ($event.target as HTMLInputElement).value)"
          />
          <span class="shrink-0 text-muted">–</span>
          <input
            type="number"
            min="0"
            placeholder="50"
            :class="rangeInput"
            :value="modelValue.maxArea ?? ''"
            @input="onNumberInput('maxArea', ($event.target as HTMLInputElement).value)"
          />
        </div>
      </div>

      <div class="flex flex-col gap-2">
        <span class="text-xs font-medium uppercase tracking-wide text-muted">Precio (€)</span>
        <div class="flex items-center gap-2">
          <input
            type="number"
            min="0"
            placeholder="100.000"
            :class="rangeInput"
            :value="modelValue.minPrice ?? ''"
            @input="onNumberInput('minPrice', ($event.target as HTMLInputElement).value)"
          />
          <span class="shrink-0 text-muted">–</span>
          <input
            type="number"
            min="0"
            placeholder="170.000"
            :class="rangeInput"
            :value="modelValue.maxPrice ?? ''"
            @input="onNumberInput('maxPrice', ($event.target as HTMLInputElement).value)"
          />
        </div>
      </div>

      <div class="flex flex-col gap-2">
        <span class="text-xs font-medium uppercase tracking-wide text-muted">Características</span>
        <div class="flex flex-wrap gap-2">
          <button
            v-for="feature in FEATURES"
            :key="feature.value"
            type="button"
            :class="(modelValue.features ?? []).includes(feature.value) ? pillActive : pillInactive"
            @click="toggleFeature(feature.value)"
          >
            {{ feature.label }}
          </button>
          <button
            type="button"
            :class="modelValue.parking ? pillActive : pillInactive"
            @click="update('parking', modelValue.parking ? undefined : true)"
          >
            Parking
          </button>
          <button
            type="button"
            :class="modelValue.availableOnly ? pillActive : pillInactive"
            @click="update('availableOnly', modelValue.availableOnly ? undefined : true)"
          >
            Solo disponibles
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
