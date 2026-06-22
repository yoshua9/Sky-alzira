
<script setup lang="ts">
import { nextTick, onMounted, ref, watch } from 'vue'
import { useCopilotStore } from '../../stores/copilot'
import { useSessionStore } from '../../stores/session'
import { confirmCopilotAction, getCopilotHistory, sendCopilotMessage } from '../../lib/copilot'
import { describeApiError } from '../../lib/dealErrors'
import type { CopilotResponse } from '../../types/copilot'
import CopilotMessageBubble from './CopilotMessageBubble.vue'
import CopilotConfirmationCard from './CopilotConfirmationCard.vue'

const copilotStore = useCopilotStore()
const sessionStore = useSessionStore()

const inputText = ref('')
const scrollContainer = ref<HTMLElement | null>(null)

watch(
  () => copilotStore.entries.length,
  async () => {
    await nextTick()
    scrollContainer.value?.scrollTo({ top: scrollContainer.value.scrollHeight, behavior: 'smooth' })
  },
)

// Rebuilds the visible transcript from the backend on the first real mount
// after a page load — the panel's own v-if unmounts/remounts it on every
// close/reopen, so `hydrated` (in the store, not a local ref) is what stops
// this from refetching on every toggle within one SPA session. No history
// to rebuild for a brand-new visitor who has no session token yet.
onMounted(async () => {
  if (copilotStore.hydrated || !sessionStore.token) {
    return
  }

  copilotStore.loading = true

  try {
    copilotStore.setEntries(await getCopilotHistory(sessionStore.token))
  } catch (e) {
    copilotStore.error = describeApiError(e)
  } finally {
    copilotStore.loading = false
  }
})

function applyResponse(response: CopilotResponse) {
  if (response.type === 'reply') {
    copilotStore.pushAssistant(response.reply)
  } else {
    // Deliberate simplification (mirrors the backend's own all-or-nothing-per-
    // batch choice): the card is titled after the first pending action. In
    // practice the model calls exactly one gated tool per turn, per the system
    // prompt — see docs/agent-logbook.md milestone 5.
    copilotStore.pushConfirmation(response.pendingActions[0]?.tool ?? '', response.rationale)
  }
}

async function send() {
  const text = inputText.value.trim()
  if (!text || copilotStore.loading || copilotStore.pendingEntry) {
    return
  }

  copilotStore.pushUser(text)
  inputText.value = ''
  copilotStore.loading = true
  copilotStore.error = null

  try {
    applyResponse(await sendCopilotMessage(text, sessionStore.ensureToken()))
  } catch (e) {
    copilotStore.error = describeApiError(e)
  } finally {
    copilotStore.loading = false
  }
}

async function decide(confirmed: boolean) {
  if (!copilotStore.pendingEntry || copilotStore.loading) {
    return
  }

  copilotStore.loading = true
  copilotStore.error = null

  try {
    const response = await confirmCopilotAction(confirmed, sessionStore.ensureToken())
    copilotStore.resolvePending(confirmed ? 'confirmed' : 'declined')
    applyResponse(response)
  } catch (e) {
    copilotStore.error = describeApiError(e)
  } finally {
    copilotStore.loading = false
  }
}
</script>

<template>
  <div
    v-if="copilotStore.isOpen"
    class="fixed inset-x-4 bottom-24 z-50 flex h-[32rem] flex-col overflow-hidden rounded-xl border border-border bg-white shadow-2xl sm:inset-x-auto sm:right-6 sm:w-full sm:max-w-[500px]"
  >
    <div class="flex items-center justify-between border-b border-border bg-panel px-4 py-3">
      <p class="font-display text-base font-semibold text-ink">Copiloto Sky Alzira</p>
      <button type="button" class="text-muted hover:text-ink" aria-label="Cerrar" @click="copilotStore.close()">
        ✕
      </button>
    </div>

    <div ref="scrollContainer" class="flex-1 space-y-3 overflow-y-auto px-4 py-4">
      <p v-if="copilotStore.entries.length === 0" class="text-sm text-muted">
        Pregúntame por unidades disponibles, o pídeme que avance tu reserva — puedo buscar, reservar, bloquear
        la unidad, pagar y generar el contrato y el recibo por ti.
      </p>

      <template v-for="(entry, index) in copilotStore.entries" :key="index">
        <CopilotMessageBubble
          v-if="entry.kind === 'user' || entry.kind === 'assistant'"
          :role="entry.kind"
          :text="entry.text"
        />
        <CopilotConfirmationCard
          v-else
          :tool="entry.tool"
          :rationale="entry.rationale"
          :resolved="entry.resolved"
          :loading="copilotStore.loading"
          @decide="decide"
        />
      </template>

      <p v-if="copilotStore.loading" class="text-sm text-muted">Pensando…</p>
      <p v-if="copilotStore.error" class="rounded border border-alert/30 bg-alert/5 p-2 text-sm text-alert">
        {{ copilotStore.error }}
      </p>
    </div>

    <form class="flex gap-2 border-t border-border p-3" @submit.prevent="send">
      <input
        v-model="inputText"
        type="text"
        placeholder="Escribe un mensaje…"
        class="flex-1 rounded-full border border-border px-3 py-2 text-sm"
        :disabled="copilotStore.loading || !!copilotStore.pendingEntry"
      />
      <button
        type="submit"
        class="rounded-full bg-accent px-4 py-2 text-sm font-medium text-white disabled:cursor-not-allowed disabled:opacity-40"
        :disabled="copilotStore.loading || !!copilotStore.pendingEntry || !inputText.trim()"
      >
        Enviar
      </button>
    </form>
  </div>
</template>
