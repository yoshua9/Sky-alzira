<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useSessionStore } from '../../stores/session'
import { createPaymentIntent, confirmPayment } from '../../lib/deals'
import { describeApiError } from '../../lib/dealErrors'
import { useCountdown } from '../../composables/useCountdown'

const router = useRouter()
const sessionStore = useSessionStore()
const deal = computed(() => sessionStore.deal!)

const { formatted, expired } = useCountdown(() => deal.value.lockedUntil)

const initializing = ref(true)
const initError = ref<string | null>(null)
const paying = ref(false)
const payError = ref<string | null>(null)

// Local to this component, not the session store: lost on a refresh by design.
// If a refresh happens between paying and getting a response, the deal is
// refetched (CheckoutLayout) and this view redirects straight to confirmation
// instead of retrying — so there's no scenario where a stale key would need to
// survive a reload.
let idempotencyKey: string | null = null

function ensureIdempotencyKey(): string {
  idempotencyKey ??= crypto.randomUUID()
  return idempotencyKey
}

const currency = new Intl.NumberFormat('es-ES', { style: 'currency', currency: 'EUR' })

onMounted(async () => {
  // deal.status is the authoritative source for what this screen should do —
  // never assume CreatePaymentIntent needs (re-)calling just because this route
  // was reached.
  if (deal.value.status === 'paid' || deal.value.status === 'contract_ready') {
    router.replace({ name: 'checkout-confirmation', params: { dealId: deal.value.id } })
    return
  }

  if (deal.value.status === 'payment_pending') {
    // A payment intent already exists (e.g. a refresh between creating it and
    // confirming) — deal.payment came back populated from CheckoutLayout's GET.
    initializing.value = false
    return
  }

  try {
    sessionStore.setDeal(await createPaymentIntent(deal.value.id, sessionStore.token))
  } catch (e) {
    initError.value = describeApiError(e)
  } finally {
    initializing.value = false
  }
})

async function payNow() {
  paying.value = true
  payError.value = null

  try {
    const updated = await confirmPayment(deal.value.id, ensureIdempotencyKey(), sessionStore.token)
    sessionStore.setDeal(updated)
    router.push({ name: 'checkout-confirmation', params: { dealId: updated.id } })
  } catch (e) {
    payError.value = describeApiError(e)
  } finally {
    paying.value = false
  }
}
</script>

<template>
  <div class="rounded-lg border border-border bg-white p-8">
    <h1 class="mb-2 font-display text-2xl font-bold text-ink">Pago de la reserva</h1>
    <p class="mb-6 text-muted">
      Entorno de pruebas: no se procesa ningún pago real. Pulsa el botón para simular una pasarela de pago.
    </p>

    <div v-if="initializing" class="text-muted">Preparando el pago…</div>
    <div v-else-if="initError" class="rounded border border-alert/30 bg-alert/5 p-4 text-alert">{{ initError }}</div>

    <template v-else>
      <div class="mb-6 flex items-center justify-between rounded-lg bg-panel px-6 py-4">
        <div>
          <p class="text-xs font-medium uppercase tracking-wide text-muted">Importe de la reserva</p>
          <p class="font-display text-2xl font-bold text-ink">
            {{ currency.format(deal.payment?.amountEur ?? 0) }}
          </p>
        </div>
        <div class="text-right">
          <p class="text-xs font-medium uppercase tracking-wide text-muted">Bloqueo expira en</p>
          <p class="font-display text-lg font-semibold" :class="expired ? 'text-alert' : 'text-ink'">
            {{ formatted }}
          </p>
        </div>
      </div>

      <p v-if="expired" class="mb-4 text-sm text-alert">
        El bloqueo ha caducado mientras esperabas — el pago será rechazado. Vuelve al listado e inténtalo de nuevo.
      </p>

      <p v-if="payError" class="mb-4 rounded border border-alert/30 bg-alert/5 p-4 text-sm text-alert">
        {{ payError }}
      </p>

      <button
        type="button"
        class="w-full rounded-full bg-accent px-6 py-3 text-sm font-medium text-white disabled:cursor-not-allowed disabled:opacity-40"
        :disabled="paying || expired"
        @click="payNow"
      >
        {{ paying ? 'Procesando pago…' : 'Simular pago con tarjeta' }}
      </button>
    </template>
  </div>
</template>
