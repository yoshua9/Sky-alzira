<script setup lang="ts">
import { useCopilotStore } from '../../stores/copilot'

const copilotStore = useCopilotStore()
</script>

<template>
  <button
    type="button"
    class="fixed bottom-6 right-6 z-50 flex size-14 items-center justify-center rounded-full bg-accent text-2xl text-white shadow-lg transition hover:scale-105"
    :aria-label="copilotStore.isOpen ? 'Cerrar el copiloto' : 'Abrir el copiloto'"
    @click="copilotStore.toggle()"
  >
    {{ copilotStore.isOpen ? '✕' : '💬' }}
  </button>
</template>
