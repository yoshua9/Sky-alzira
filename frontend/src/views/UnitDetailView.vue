<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ApiError } from '../lib/api'
import { getUnitDetail } from '../lib/units'
import { createDeal, lockUnit } from '../lib/deals'
import { describeApiError } from '../lib/dealErrors'
import { useSessionStore } from '../stores/session'
import type { UnitDetail } from '../types/unit'
import StatusBadge from '../components/StatusBadge.vue'
import PaymentPlanTable from '../components/PaymentPlanTable.vue'

const route = useRoute()
const router = useRouter()
const sessionStore = useSessionStore()

const unit = ref<UnitDetail | null>(null)
const loading = ref(false)
const error = ref<string | null>(null)

const reserving = ref(false)
const reserveError = ref<string | null>(null)

async function load() {
  loading.value = true
  error.value = null
  unit.value = null

  try {
    unit.value = await getUnitDetail(route.params.unitId as string)
  } catch (e) {
    if (e instanceof ApiError && e.status === 404) {
      error.value = 'No encontramos esta unidad.'
    } else {
      error.value = e instanceof Error ? e.message : 'No se pudo cargar la unidad.'
    }
  } finally {
    loading.value = false
  }
}

onMounted(load)
watch(() => route.params.unitId, load)

async function reserve() {
  if (!unit.value) return

  reserving.value = true
  reserveError.value = null

  try {
    const deal = await createDeal(unit.value.unitId, sessionStore.token)
    sessionStore.setToken(deal.sessionToken)

    const locked = await lockUnit(deal.id, sessionStore.token)
    sessionStore.setDeal(locked)

    router.push({ name: 'checkout-lock', params: { dealId: locked.id } })
  } catch (e) {
    reserveError.value = describeApiError(e)
  } finally {
    reserving.value = false
  }
}

const currency = new Intl.NumberFormat('es-ES', {
  style: 'currency',
  currency: 'EUR',
  maximumFractionDigits: 0,
})

const featureLabels: Record<string, string> = {
  ascensor: 'Ascensor',
  terraza: 'Terraza',
  balcon: 'Balcón',
}
</script>

<template>
  <div class="mx-auto max-w-4xl px-6 py-10">
    <RouterLink to="/" class="mb-6 inline-block text-sm text-accent hover:underline">
      &larr; Volver al listado
    </RouterLink>

    <div v-if="loading" class="text-muted">Cargando…</div>
    <div v-else-if="error" class="rounded border border-alert/30 bg-alert/5 p-4 text-alert">{{ error }}</div>

    <template v-else-if="unit">
      <div class="mb-6 flex items-start justify-between gap-4">
        <div>
          <h1 class="font-display text-3xl font-bold text-ink">Planta {{ unit.floor }} · Puerta {{ unit.door }}</h1>
          <p class="text-muted">{{ unit.unitId }} · {{ unit.areaM2 }} m²</p>
        </div>
        <StatusBadge :status="unit.effectiveStatus" />
      </div>

      <ul class="mb-6 flex flex-wrap gap-2 text-sm text-muted">
        <li v-for="feature in unit.features" :key="feature" class="rounded-full bg-panel px-3 py-1">
          {{ featureLabels[feature] ?? feature }}
        </li>
        <li v-if="unit.includesParking" class="rounded-full bg-panel px-3 py-1">Parking incluido</li>
      </ul>

      <div class="mb-10 flex flex-wrap items-center justify-between gap-4">
        <p class="font-display text-2xl font-bold text-accent">{{ currency.format(unit.askingPriceEur) }}</p>

        <div v-if="unit.effectiveStatus === 'available'">
          <button
            type="button"
            class="rounded-full bg-accent px-6 py-2.5 text-sm font-medium text-white disabled:cursor-not-allowed disabled:opacity-40"
            :disabled="reserving"
            @click="reserve"
          >
            {{ reserving ? 'Reservando…' : 'Reservar esta unidad' }}
          </button>
        </div>
        <p v-else class="text-sm text-muted">Esta unidad no está disponible para reservar ahora mismo.</p>
      </div>

      <p v-if="reserveError" class="mb-10 rounded border border-alert/30 bg-alert/5 p-4 text-sm text-alert">
        {{ reserveError }}
      </p>

      <h2 class="mb-4 font-display text-xl font-semibold text-ink">Plan de pagos</h2>
      <PaymentPlanTable :steps="unit.paymentPlan" />
    </template>
  </div>
</template>
