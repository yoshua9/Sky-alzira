export type DealDocumentType = 'contract_draft' | 'contract_final' | 'receipt'

export interface DealDocument {
  id: number
  dealId: number
  type: DealDocumentType
  content: string
  createdAt: string
}
