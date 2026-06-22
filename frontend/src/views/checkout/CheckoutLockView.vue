<script setup lang="ts">
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { useSessionStore } from '../../stores/session'
import { useCountdown } from '../../composables/useCountdown'

const router = useRouter()
const sessionStore = useSessionStore()

const deal = computed(() => sessionStore.deal!)
const { formatted, expired } = useCountdown(() => deal.value.lockedUntil)

function goToConditions() {
  router.push({ name: 'checkout-conditions', params: { dealId: deal.value.id } })
}
</script>

<template>
  <!-- flex column + gap, not text-center + ad-hoc margins: gap guarantees even
       separation regardless of which optional elements (the "expired" message)
       end up rendering, and items-center centers every child consistently
       regardless of its own display type (text-align centering depends on the
       child being inline-level, which a <button> isn't reliably across
       browsers). -->
  <div class="flex flex-col items-center gap-5 rounded-lg border border-border bg-white p-6 text-center sm:gap-6 sm:p-8">
    <p class="text-3xl">🔒</p>
    <h1 class="font-display text-2xl font-bold text-ink">Unidad bloqueada para ti</h1>
    <p class="text-muted">
      Hemos reservado temporalmente la unidad <strong class="text-ink">{{ deal.unitId }}</strong> mientras
      completas la reserva.
    </p>

    <div class="flex flex-col items-center rounded-lg bg-panel px-6 py-4 sm:px-8">
      <span class="text-xs font-medium uppercase tracking-wide text-muted">Tiempo restante</span>
      <span class="font-display text-3xl font-bold" :class="expired ? 'text-alert' : 'text-accent'">
        {{ formatted }}
      </span>
    </div>

    <p v-if="expired" class="text-sm text-alert">
      El bloqueo ha caducado. Vuelve al listado e inténtalo de nuevo.
    </p>

    <button
      type="button"
      class="w-full rounded-full bg-accent px-6 py-2.5 text-sm font-medium text-white disabled:cursor-not-allowed disabled:opacity-40 sm:w-auto"
      :disabled="expired"
      @click="goToConditions"
    >
      Continuar a revisar condiciones
    </button>
  </div>
</template>
