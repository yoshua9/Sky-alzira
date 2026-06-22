<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useSessionStore } from '../../stores/session'
import { getUnitDetail } from '../../lib/units'
import { reviewConditions } from '../../lib/deals'
import { describeApiError } from '../../lib/dealErrors'
import type { UnitDetail } from '../../types/unit'
import PaymentPlanTable from '../../components/PaymentPlanTable.vue'

const router = useRouter()
const sessionStore = useSessionStore()
const deal = computed(() => sessionStore.deal!)

const unit = ref<UnitDetail | null>(null)
const loadError = ref<string | null>(null)
const acknowledged = ref(false)
const submitting = ref(false)
const submitError = ref<string | null>(null)

onMounted(async () => {
  // Already reviewed in a previous visit to this step (e.g. the user refreshed
  // after confirming, or came back via the browser's back button) — nothing left
  // to confirm, and re-submitting would 409 (deal_not_locking) once status has
  // moved past 'locking'. Skip straight to the next step instead of asking again.
  if (deal.value.termsReviewedAt) {
    router.replace({ name: 'checkout-payment', params: { dealId: deal.value.id } })
    return
  }

  try {
    unit.value = await getUnitDetail(deal.value.unitId)
  } catch (e) {
    loadError.value = describeApiError(e)
  }
})

async function confirm() {
  submitting.value = true
  submitError.value = null

  try {
    const updated = await reviewConditions(deal.value.id, sessionStore.token)
    sessionStore.setDeal(updated)
    router.push({ name: 'checkout-payment', params: { dealId: updated.id } })
  } catch (e) {
    submitError.value = describeApiError(e)
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div class="rounded-lg border border-border bg-white p-8">
    <h1 class="mb-2 font-display text-2xl font-bold text-ink">Revisa las condiciones</h1>
    <p class="mb-6 text-muted">
      Antes de pagar la reserva, confirma que has revisado el plan de pagos completo de
      <strong class="text-ink">{{ deal.unitId }}</strong>.
    </p>

    <div v-if="loadError" class="rounded border border-alert/30 bg-alert/5 p-4 text-alert">{{ loadError }}</div>

    <template v-else-if="unit">
      <PaymentPlanTable :steps="unit.paymentPlan" class="mb-6" />

      <label class="mb-6 flex items-start gap-3 text-sm text-ink">
        <input v-model="acknowledged" type="checkbox" class="mt-0.5 size-4 shrink-0" />
        He revisado el plan de pagos y las condiciones de la reserva de esta unidad.
      </label>

      <p v-if="submitError" class="mb-4 rounded border border-alert/30 bg-alert/5 p-4 text-sm text-alert">
        {{ submitError }}
      </p>

      <button
        type="button"
        class="rounded-full bg-accent px-6 py-2.5 text-sm font-medium text-white disabled:cursor-not-allowed disabled:opacity-40"
        :disabled="!acknowledged || submitting"
        @click="confirm"
      >
        {{ submitting ? 'Confirmando…' : 'Confirmar condiciones' }}
      </button>
    </template>

    <div v-else class="text-muted">Cargando el plan de pagos…</div>
  </div>
</template>
