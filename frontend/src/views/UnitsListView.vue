<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { searchUnits } from '../lib/units'
import type { Unit, UnitSearchFilters } from '../types/unit'
import UnitCard from '../components/UnitCard.vue'
import UnitFilters from '../components/UnitFilters.vue'

const route = useRoute()
const router = useRouter()

function parseFiltersFromQuery(): UnitSearchFilters {
  const q = route.query
  const features = q.features

  return {
    floor: q.floor ? Number(q.floor) : undefined,
    minArea: q.minArea ? Number(q.minArea) : undefined,
    maxArea: q.maxArea ? Number(q.maxArea) : undefined,
    minPrice: q.minPrice ? Number(q.minPrice) : undefined,
    maxPrice: q.maxPrice ? Number(q.maxPrice) : undefined,
    parking: q.parking === 'true' ? true : undefined,
    availableOnly: q.availableOnly === 'true' ? true : undefined,
    features: features ? (Array.isArray(features) ? (features as string[]) : [features as string]) : undefined,
  }
}

const filters = ref<UnitSearchFilters>(parseFiltersFromQuery())

const units = ref<Unit[]>([])
// Populated once, unfiltered, on mount — kept separate from `units` (the filtered
// result set) specifically so the floor selector's own options don't shrink to
// whatever floor is currently selected, and so the "X de Y unidades" count has a
// stable denominator.
const allUnits = ref<Unit[]>([])

const loading = ref(false)
const error = ref<string | null>(null)

const availableFloors = computed(() => {
  const floors = new Set(allUnits.value.map((unit) => unit.floor))
  return Array.from(floors).sort((a, b) => a - b)
})

function syncQuery() {
  const query: Record<string, string | string[]> = {}

  if (filters.value.floor !== undefined) query.floor = String(filters.value.floor)
  if (filters.value.minArea !== undefined) query.minArea = String(filters.value.minArea)
  if (filters.value.maxArea !== undefined) query.maxArea = String(filters.value.maxArea)
  if (filters.value.minPrice !== undefined) query.minPrice = String(filters.value.minPrice)
  if (filters.value.maxPrice !== undefined) query.maxPrice = String(filters.value.maxPrice)
  if (filters.value.parking) query.parking = 'true'
  if (filters.value.availableOnly) query.availableOnly = 'true'
  if (filters.value.features?.length) query.features = filters.value.features

  router.replace({ query })
}

async function fetchUnits() {
  loading.value = true
  error.value = null

  try {
    units.value = await searchUnits(filters.value)
  } catch (e) {
    error.value = e instanceof Error ? e.message : 'No se pudo cargar el listado.'
  } finally {
    loading.value = false
  }
}

let debounceHandle: ReturnType<typeof setTimeout> | undefined

watch(
  filters,
  () => {
    syncQuery()
    if (debounceHandle) clearTimeout(debounceHandle)
    debounceHandle = setTimeout(fetchUnits, 300)
  },
  { deep: true },
)

onMounted(async () => {
  allUnits.value = await searchUnits({})
  await fetchUnits()
})
</script>

<template>
  <div class="mx-auto max-w-6xl px-6 py-8">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
      <div>
        <p class="text-xs font-semibold uppercase tracking-widest text-muted">Catálogo</p>
        <h1 class="font-display text-4xl font-bold text-ink">Encuentra tu estudio</h1>
      </div>
      <p class="text-sm text-muted">{{ units.length }} de {{ allUnits.length }} unidades</p>
    </div>

    <UnitFilters v-model="filters" :available-floors="availableFloors" class="mb-8" />

    <div v-if="loading && units.length === 0" class="text-muted">Cargando unidades…</div>
    <div v-else-if="error" class="rounded border border-alert/30 bg-alert/5 p-4 text-alert">{{ error }}</div>
    <div v-else-if="units.length === 0" class="text-muted">No hay unidades que coincidan con estos filtros.</div>

    <div v-else class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
      <UnitCard v-for="unit in units" :key="unit.unitId" :unit="unit" />
    </div>
  </div>
</template>
