import { post, withSessionToken } from './api'
import type { DealDocument } from '../types/document'

export function generateFinalContract(dealId: number, sessionToken: string | null): Promise<DealDocument> {
  return post<DealDocument>(`/deals/${dealId}/contract-final`, undefined, withSessionToken(sessionToken))
}

export function issueReceipt(dealId: number, sessionToken: string | null): Promise<DealDocument> {
  return post<DealDocument>(`/deals/${dealId}/receipt`, undefined, withSessionToken(sessionToken))
}
