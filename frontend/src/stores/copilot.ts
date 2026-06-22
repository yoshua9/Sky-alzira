import { defineStore } from 'pinia'
import type { CopilotEntry } from '../types/copilot'

export type { CopilotEntry }

/**
 * In-memory only, deliberately not persisted to localStorage — unlike the deal
 * state in stores/session.ts, this is purely a UI transcript, not data anything
 * else could act on, so there's no drift risk in losing it on a refresh. The
 * transcript is rebuilt from GET /copilot/messages on first open instead
 * (CopilotPanel.vue's onMounted) — same "backend is the source of truth" pattern
 * as the deal refactor (decision 41), applied to conversational state.
 */
export const useCopilotStore = defineStore('copilot', {
  state: () => ({
    isOpen: false,
    entries: [] as CopilotEntry[],
    loading: false,
    error: null as string | null,
    // Avoids re-fetching history on every panel close/reopen within one SPA
    // session (the panel's `v-if` unmounts/remounts it each time) — only a
    // genuine page reload should trigger a fresh fetch.
    hydrated: false,
  }),
  getters: {
    pendingEntry(state): CopilotEntry | null {
      const last = state.entries[state.entries.length - 1]

      return last && last.kind === 'confirmation' && last.resolved === null ? last : null
    },
  },
  actions: {
    toggle() {
      this.isOpen = !this.isOpen
    },
    close() {
      this.isOpen = false
    },
    setEntries(entries: CopilotEntry[]) {
      this.entries = entries
      this.hydrated = true
    },
    pushUser(text: string) {
      this.entries.push({ kind: 'user', text })
    },
    pushAssistant(text: string) {
      this.entries.push({ kind: 'assistant', text })
    },
    pushConfirmation(tool: string, rationale: string) {
      this.entries.push({ kind: 'confirmation', tool, rationale, resolved: null })
    },
    resolvePending(decision: 'confirmed' | 'declined') {
      const entry = this.pendingEntry

      if (entry && entry.kind === 'confirmation') {
        entry.resolved = decision
      }
    },
  },
})
