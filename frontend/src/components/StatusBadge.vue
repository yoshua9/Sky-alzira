<script setup lang="ts">
import { computed } from 'vue'
import type { UnitStatus } from '../types/unit'

const props = defineProps<{ status: UnitStatus }>()

const presentation: Record<UnitStatus, { label: string; classes: string }> = {
  available: { label: 'Disponible', classes: 'bg-status-available-bg text-status-available-text' },
  locked: { label: 'En proceso', classes: 'bg-status-locked-bg text-status-locked-text' },
  reserved_paid: { label: 'Reservada', classes: 'bg-status-reserved-bg text-status-reserved-text' },
  contract_ready: { label: 'Contrato firmado', classes: 'bg-status-final-bg text-status-final-text' },
}

const current = computed(() => presentation[props.status])
</script>

<template>
  <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-medium" :class="current.classes">
    {{ current.label }}
  </span>
</template>
