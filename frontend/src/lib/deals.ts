import { get, post, withSessionToken } from './api'
import type { Deal } from '../types/deal'
import type { DealEvent } from '../types/dealEvent'

export function createDeal(unitId: string, sessionToken: string | null): Promise<Deal> {
  return post<Deal>('/deals', { unitId }, withSessionToken(sessionToken))
}

/**
 * The only source of truth for a deal's current state — see docs/agent-logbook.md:
 * the frontend deliberately does not cache deal/payment/document state locally
 * beyond a single render, precisely so it can't drift from what the backend (or,
 * from milestone 5, the copilot) has actually done to this deal.
 */
export function getDeal(dealId: number, sessionToken: string | null): Promise<Deal> {
  return get<Deal>(`/deals/${dealId}`, withSessionToken(sessionToken))
}

export function lockUnit(dealId: number, sessionToken: string | null): Promise<Deal> {
  return post<Deal>(`/deals/${dealId}/lock`, undefined, withSessionToken(sessionToken))
}

export function reviewConditions(dealId: number, sessionToken: string | null): Promise<Deal> {
  return post<Deal>(`/deals/${dealId}/review-conditions`, undefined, withSessionToken(sessionToken))
}

export function createPaymentIntent(dealId: number, sessionToken: string | null): Promise<Deal> {
  return post<Deal>(`/deals/${dealId}/payment-intent`, undefined, withSessionToken(sessionToken))
}

export function confirmPayment(dealId: number, idempotencyKey: string, sessionToken: string | null): Promise<Deal> {
  return post<Deal>(`/deals/${dealId}/confirm-payment`, { idempotencyKey }, withSessionToken(sessionToken))
}

export function getDealTimeline(dealId: number, sessionToken: string | null): Promise<DealEvent[]> {
  return get<DealEvent[]>(`/deals/${dealId}/timeline`, withSessionToken(sessionToken))
}
