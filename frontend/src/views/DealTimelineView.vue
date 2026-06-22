<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { useSessionStore } from '../stores/session'
import { getDealTimeline } from '../lib/deals'
import { describeApiError } from '../lib/dealErrors'
import { toolLabel, summarize, formatTimestamp } from '../lib/dealEventSummaries'
import type { DealEvent } from '../types/dealEvent'

const route = useRoute()
const sessionStore = useSessionStore()
const dealId = computed(() => Number(route.params.dealId))

const events = ref<DealEvent[]>([])
const loading = ref(true)
const error = ref<string | null>(null)
const expanded = ref<Set<number>>(new Set())

async function load() {
  loading.value = true
  error.value = null

  try {
    events.value = await getDealTimeline(dealId.value, sessionStore.token)
  } catch (e) {
    error.value = describeApiError(e)
  } finally {
    loading.value = false
  }
}

function toggle(id: number) {
  if (expanded.value.has(id)) {
    expanded.value.delete(id)
  } else {
    expanded.value.add(id)
  }
}

onMounted(load)
</script>

<template>
  <div class="mx-auto max-w-2xl px-6 py-10">
    <RouterLink
      :to="{ name: 'checkout-confirmation', params: { dealId } }"
      class="mb-6 inline-block text-sm text-accent hover:underline"
    >
      &larr; Volver a la reserva
    </RouterLink>

    <h1 class="mb-6 font-display text-2xl font-bold text-ink">Historial de la reserva #{{ dealId }}</h1>

    <div v-if="loading" class="text-muted">Cargando…</div>
    <div v-else-if="error" class="rounded border border-alert/30 bg-alert/5 p-4 text-alert">{{ error }}</div>
    <p v-else-if="events.length === 0" class="text-muted">Todavía no hay eventos registrados para esta reserva.</p>

    <ol v-else class="space-y-4">
      <li v-for="event in events" :key="event.id" class="rounded-lg border border-border bg-white p-5">
        <div class="flex items-start justify-between gap-4">
          <div>
            <p class="font-display text-base font-semibold text-ink">{{ toolLabel(event.toolName) }}</p>
            <p class="mt-1 text-sm text-muted">{{ summarize(event) }}</p>
          </div>
          <p class="shrink-0 text-xs text-muted">{{ formatTimestamp(event.createdAt) }}</p>
        </div>

        <button type="button" class="mt-3 text-xs font-medium text-accent hover:underline" @click="toggle(event.id)">
          {{ expanded.has(event.id) ? 'Ocultar detalles técnicos' : 'Ver detalles técnicos' }}
        </button>

        <div v-if="expanded.has(event.id)" class="mt-3 grid gap-3 sm:grid-cols-2">
          <div>
            <p class="mb-1 text-xs font-medium uppercase tracking-wide text-muted">Input</p>
            <pre class="overflow-x-auto rounded bg-panel p-3 text-xs text-ink">{{ JSON.stringify(event.input, null, 2) }}</pre>
          </div>
          <div>
            <p class="mb-1 text-xs font-medium uppercase tracking-wide text-muted">Output</p>
            <pre class="overflow-x-auto rounded bg-panel p-3 text-xs text-ink">{{ JSON.stringify(event.output, null, 2) }}</pre>
          </div>
        </div>
      </li>
    </ol>
  </div>
</template>
