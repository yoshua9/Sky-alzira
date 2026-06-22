import type { DealDocument } from './document'

export type DealStatus = 'draft' | 'locking' | 'payment_pending' | 'paid' | 'contract_ready'

export interface DealPayment {
  status: 'pending' | 'succeeded'
  amountEur: number
}

export interface Deal {
  id: number
  unitId: string
  status: DealStatus
  termsReviewedAt: string | null
  lockedUntil: string | null
  sessionToken: string
  payment?: DealPayment
  documents?: DealDocument[]
}
