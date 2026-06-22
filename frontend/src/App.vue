<script setup lang="ts">
import CopilotButton from './components/copilot/CopilotButton.vue'
import CopilotPanel from './components/copilot/CopilotPanel.vue'
</script>

<template>
  <div class="flex min-h-screen flex-col bg-page">
    <header class="border-b border-border bg-white">
      <div class="mx-auto max-w-6xl px-6 py-6">
        <RouterLink to="/" class="block">
          <p class="font-display text-2xl text-ink">Sky Alzira</p>
          <p class="text-sm text-muted">Tulell, Alzira — Valencia</p>
        </RouterLink>
      </div>
    </header>
    <main class="flex-1">
      <RouterView />
    </main>

    <!-- Mounted globally, not per-route: the copilot coexists with the manual
         checkout flow (milestones 3-4) rather than replacing it, reachable from
         any page. -->
    <CopilotPanel />
    <CopilotButton />
  </div>
</template>
