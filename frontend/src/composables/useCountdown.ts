import { computed, onMounted, onUnmounted, ref } from 'vue'

/**
 * Ticks every second towards an absolute ISO timestamp (the unit's locked_until).
 * Used by both the lock-confirmation step and the payment step — the TTL keeps
 * running during payment too, so both screens need the same live countdown.
 */
export function useCountdown(targetIso: () => string | null) {
  const now = ref(Date.now())
  let interval: ReturnType<typeof setInterval> | undefined

  onMounted(() => {
    interval = setInterval(() => {
      now.value = Date.now()
    }, 1000)
  })

  onUnmounted(() => {
    if (interval) clearInterval(interval)
  })

  const remainingSeconds = computed(() => {
    const target = targetIso()
    if (!target) return 0
    return Math.max(0, Math.floor((new Date(target).getTime() - now.value) / 1000))
  })

  const formatted = computed(() => {
    const minutes = Math.floor(remainingSeconds.value / 60)
    const seconds = remainingSeconds.value % 60
    return `${minutes}:${seconds.toString().padStart(2, '0')}`
  })

  const expired = computed(() => targetIso() !== null && remainingSeconds.value <= 0)

  return { remainingSeconds, formatted, expired }
}
