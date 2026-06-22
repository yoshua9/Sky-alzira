<script setup lang="ts">
defineProps<{ title: string; content: string }>()
</script>

<template>
  <div class="rounded-lg border border-border bg-panel p-5 text-left">
    <h3 class="mb-3 font-display text-lg font-semibold text-ink">{{ title }}</h3>
    <pre class="max-h-72 overflow-y-auto whitespace-pre-wrap font-body text-sm text-ink">{{ content }}</pre>
  </div>
</template>
