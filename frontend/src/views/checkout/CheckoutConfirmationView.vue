<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useSessionStore } from '../../stores/session'
import { getDeal } from '../../lib/deals'
import { generateFinalContract, issueReceipt } from '../../lib/documents'
import { describeApiError } from '../../lib/dealErrors'
import DocumentViewer from '../../components/DocumentViewer.vue'

const sessionStore = useSessionStore()
const deal = computed(() => sessionStore.deal!)

const contractFinal = computed(() => deal.value.documents?.find((d) => d.type === 'contract_final') ?? null)
const receiptDocument = computed(() => deal.value.documents?.find((d) => d.type === 'receipt') ?? null)

const contractLoading = ref(false)
const contractError = ref<string | null>(null)
const receiptLoading = ref(false)
const receiptError = ref<string | null>(null)

const currency = new Intl.NumberFormat('es-ES', { style: 'currency', currency: 'EUR' })

async function refetchDeal() {
  sessionStore.setDeal(await getDeal(deal.value.id, sessionStore.token))
}

onMounted(async () => {
  // CheckoutLayout's GET ran on entering /deals/:dealId, but whichever action
  // brought us to THIS step (ConfirmPayment) doesn't load `documents` on its own
  // response — refetch explicitly so contractFinal/receiptDocument below reflect
  // reality, not a stale shape left over from a previous step's response.
  try {
    await refetchDeal()
  } catch {
    // Falls through to the generation attempts below, which will surface their
    // own error against the deal id we already have.
  }

  if (!contractFinal.value) {
    contractLoading.value = true
    try {
      await generateFinalContract(deal.value.id, sessionStore.token)
      await refetchDeal()
    } catch (e) {
      contractError.value = describeApiError(e)
    } finally {
      contractLoading.value = false
    }
  }

  if (!receiptDocument.value) {
    receiptLoading.value = true
    try {
      await issueReceipt(deal.value.id, sessionStore.token)
      await refetchDeal()
    } catch (e) {
      receiptError.value = describeApiError(e)
    } finally {
      receiptLoading.value = false
    }
  }
})
</script>

<template>
  <div class="rounded-lg border border-border bg-white p-8 text-center">
    <p class="mb-2 text-3xl">✅</p>
    <h1 class="mb-2 font-display text-2xl font-bold text-ink">Reserva confirmada</h1>
    <p class="mb-6 text-muted">
      Tu reserva de la unidad <strong class="text-ink">{{ deal.unitId }}</strong> está pagada y confirmada.
    </p>

    <div class="mb-8 inline-flex flex-col items-center rounded-lg bg-panel px-8 py-4">
      <span class="text-xs font-medium uppercase tracking-wide text-muted">Importe pagado</span>
      <span class="font-display text-2xl font-bold text-accent">
        {{ currency.format(deal.payment?.amountEur ?? 0) }}
      </span>
    </div>

    <div class="mb-6 space-y-4">
      <div v-if="contractLoading" class="text-sm text-muted">Generando el contrato firmado…</div>
      <p v-else-if="contractError" class="rounded border border-alert/30 bg-alert/5 p-4 text-sm text-alert">
        {{ contractError }}
      </p>
      <DocumentViewer v-else-if="contractFinal" title="Contrato firmado" :content="contractFinal.content" />

      <div v-if="receiptLoading" class="text-sm text-muted">Generando el recibo de pago…</div>
      <p v-else-if="receiptError" class="rounded border border-alert/30 bg-alert/5 p-4 text-sm text-alert">
        {{ receiptError }}
      </p>
      <DocumentViewer v-else-if="receiptDocument" title="Recibo de pago" :content="receiptDocument.content" />
    </div>

    <div class="flex items-center justify-center gap-4 text-sm font-medium">
      <RouterLink :to="{ name: 'deal-timeline', params: { dealId: deal.id } }" class="text-accent hover:underline">
        Ver historial de la reserva
      </RouterLink>
      <span class="text-border">·</span>
      <RouterLink to="/" class="text-accent hover:underline">Volver al listado</RouterLink>
    </div>
  </div>
</template>
