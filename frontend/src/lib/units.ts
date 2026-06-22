import { get } from './api'
import type { Unit, UnitDetail, UnitSearchFilters } from '../types/unit'

export function searchUnits(filters: UnitSearchFilters): Promise<Unit[]> {
  const params = new URLSearchParams()

  if (filters.floor !== undefined) params.set('floor', String(filters.floor))
  if (filters.minArea !== undefined) params.set('minArea', String(filters.minArea))
  if (filters.maxArea !== undefined) params.set('maxArea', String(filters.maxArea))
  if (filters.minPrice !== undefined) params.set('minPrice', String(filters.minPrice))
  if (filters.maxPrice !== undefined) params.set('maxPrice', String(filters.maxPrice))
  if (filters.parking !== undefined) params.set('parking', String(filters.parking))
  if (filters.availableOnly !== undefined) params.set('availableOnly', String(filters.availableOnly))
  filters.features?.forEach((feature) => params.append('features[]', feature))

  const query = params.toString()

  return get<Unit[]>(`/units${query ? `?${query}` : ''}`)
}

export function getUnitDetail(unitId: string): Promise<UnitDetail> {
  return get<UnitDetail>(`/units/${encodeURIComponent(unitId)}`)
}
