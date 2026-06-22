<script setup lang="ts">
defineProps<{ current: number }>()

// Purely a visual progress indicator, not a navigation menu — steps are gated by
// backend preconditions anyway (e.g. you can't pay before reviewing conditions),
// so the circles are deliberately not clickable links.
const STEPS = ['Reservar', 'Revisar condiciones', 'Pagar', 'Confirmación']
</script>

<template>
  <ol class="flex flex-wrap items-center gap-x-2 gap-y-3">
    <li v-for="(step, index) in STEPS" :key="step" class="flex items-center gap-2">
      <span
        class="flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold"
        :class="
          index + 1 <= current ? 'bg-accent text-white' : 'bg-panel text-muted'
        "
      >
        <template v-if="index + 1 < current">✓</template>
        <template v-else>{{ index + 1 }}</template>
      </span>
      <span class="text-sm" :class="index + 1 <= current ? 'font-medium text-ink' : 'text-muted'">
        {{ step }}
      </span>
      <span v-if="index < STEPS.length - 1" class="mx-1 h-px w-6 bg-border sm:w-10" />
    </li>
  </ol>
</template>
