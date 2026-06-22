<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useSessionStore } from '../../stores/session'
import { getDeal } from '../../lib/deals'
import { describeApiError } from '../../lib/dealErrors'
import CheckoutStepper from '../../components/CheckoutStepper.vue'

const route = useRoute()
const sessionStore = useSessionStore()

const dealId = computed(() => Number(route.params.dealId))
const currentStep = computed(() => (route.meta.step as number) ?? 1)

const loading = ref(true)
const error = ref<string | null>(null)

// The deal is always refetched here — never trusted from a previous render or
// from localStorage (see stores/session.ts) — so every step, including a hard
// refresh on any of them, reflects the backend's actual current state.
async function load() {
  loading.value = true
  error.value = null

  try {
    sessionStore.setDeal(await getDeal(dealId.value, sessionStore.token))
  } catch (e) {
    error.value = describeApiError(e)
  } finally {
    loading.value = false
  }
}

onMounted(load)
watch(dealId, load)
</script>

<template>
  <div class="mx-auto max-w-3xl px-6 py-10">
    <CheckoutStepper :current="currentStep" class="mb-10" />

    <div v-if="loading" class="text-center text-muted">Cargando…</div>

    <div v-else-if="error" class="rounded-lg border border-alert/30 bg-alert/5 p-6 text-center">
      <p class="mb-3 text-ink">{{ error }}</p>
      <RouterLink to="/" class="text-sm font-medium text-accent hover:underline">Volver al listado</RouterLink>
    </div>

    <RouterView v-else />
  </div>
</template>
