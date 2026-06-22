<script setup lang="ts">
import { computed } from 'vue'
import { gatedToolFallback, gatedToolTitle } from '../../lib/copilotActionLabels'

const props = defineProps<{
  tool: string
  rationale: string
  resolved: 'confirmed' | 'declined' | null
  loading: boolean
}>()

defineEmits<{ decide: [confirmed: boolean] }>()

const title = computed(() => gatedToolTitle(props.tool))
// The model's own rationale is the primary content whenever present — it
// already names the specific unit/deal. The generic fallback only covers the
// case where the model called the tool without a preceding text block.
const body = computed(() => props.rationale || gatedToolFallback(props.tool))
</script>

<template>
  <div
    class="rounded-lg border-2 p-4"
    :class="resolved ? 'border-border bg-panel' : 'border-accent bg-accent/5'"
  >
    <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-accent">{{ title }}</p>
    <p class="mb-3 whitespace-pre-wrap text-sm text-ink">{{ body }}</p>

    <p v-if="resolved === 'confirmed'" class="text-sm font-medium text-status-available-text">
      ✓ Confirmado
    </p>
    <p v-else-if="resolved === 'declined'" class="text-sm font-medium text-muted">
      ✗ No, por ahora
    </p>
    <div v-else class="flex gap-2">
      <button
        type="button"
        class="rounded-full bg-accent px-4 py-1.5 text-sm font-medium text-white disabled:cursor-not-allowed disabled:opacity-40"
        :disabled="loading"
        @click="$emit('decide', true)"
      >
        Sí, adelante
      </button>
      <button
        type="button"
        class="rounded-full border border-border px-4 py-1.5 text-sm font-medium text-ink disabled:cursor-not-allowed disabled:opacity-40"
        :disabled="loading"
        @click="$emit('decide', false)"
      >
        No, todavía no
      </button>
    </div>
  </div>
</template>
