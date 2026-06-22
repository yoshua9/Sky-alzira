export type UnitStatus = 'available' | 'locked' | 'reserved_paid' | 'contract_ready'

export interface Unit {
  unitId: string
  floor: number
  door: string
  areaM2: number
  features: string[]
  askingPriceEur: number
  includesParking: boolean
  effectiveStatus: UnitStatus
}

export interface PaymentPlanStep {
  id: string
  name: string
  when: string
  description: string | null
  extraFees: string | null
  amountEur: number
  count: number | null
  frequency: string | null
  installmentAmountEur: number | null
}

export interface UnitDetail extends Unit {
  paymentPlan: PaymentPlanStep[]
}

export interface UnitSearchFilters {
  floor?: number
  minArea?: number
  maxArea?: number
  minPrice?: number
  maxPrice?: number
  parking?: boolean
  availableOnly?: boolean
  features?: string[]
}
