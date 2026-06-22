import { defineStore } from 'pinia'
import type { Deal } from '../types/deal'

const SESSION_TOKEN_KEY = 'skyAlzira.sessionToken'

/**
 * Only the session token persists to localStorage. Deal state (status, payment,
 * documents) is intentionally NOT cached here across a refresh — it's always
 * refetched via GET /deals/{id} (see lib/deals.ts::getDeal), so this tab can never
 * show stale state once something else (a different tab, and from milestone 5 the
 * copilot) has acted on the same deal. `deal` below is in-memory only: it lets
 * sibling checkout steps within one SPA session share what the layout just
 * fetched, without surviving an actual page reload.
 */
export const useSessionStore = defineStore('session', {
  state: () => ({
    token: localStorage.getItem(SESSION_TOKEN_KEY) as string | null,
    deal: null as Deal | null,
  }),
  actions: {
    setToken(token: string) {
      this.token = token
      localStorage.setItem(SESSION_TOKEN_KEY, token)
    },
    /**
     * The copilot endpoints only return a freshly-generated token via the
     * X-Session-Token response *header* (mirroring CreateDeal's behavior), which
     * this frontend's fetch helpers don't read — rather than add header-reading
     * just for that, the panel generates its own token proactively if one
     * doesn't exist yet, exactly like ensureIdempotencyKey() does for payments.
     * Reuses the existing token from the manual flow whenever there is one.
     */
    ensureToken(): string {
      if (!this.token) {
        this.setToken(crypto.randomUUID())
      }

      return this.token!
    },
    setDeal(deal: Deal) {
      this.deal = deal
    },
  },
})
