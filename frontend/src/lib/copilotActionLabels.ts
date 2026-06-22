// Mirrors backend's CopilotTools::GATED_TOOLS exactly — these 3 names are the
// only ones the panel's confirmation card ever needs to label. Frontend-only,
// no backend change: the model's own `rationale` text is the card's primary
// content whenever present (it already names the specific unit/deal); this map
// only supplies the card's generic title and a fallback body for the rare case
// rationale comes back empty (nothing guarantees the model always produces a
// text block before a tool_use — same structural-trust gap as the gate itself).
const GATED_TOOL_TITLES: Record<string, string> = {
  LockUnit: 'Bloquear unidad',
  ConfirmPayment: 'Confirmar pago',
  GenerateFinalContract: 'Firmar contrato final',
}

const GATED_TOOL_FALLBACKS: Record<string, string> = {
  LockUnit: 'El copiloto quiere bloquear temporalmente una unidad para tu reserva.',
  ConfirmPayment: 'El copiloto quiere confirmar el pago de la reserva.',
  GenerateFinalContract: 'El copiloto quiere generar y firmar el contrato final de la reserva.',
}

export function gatedToolTitle(tool: string): string {
  return GATED_TOOL_TITLES[tool] ?? 'Confirmar acción'
}

export function gatedToolFallback(tool: string): string {
  return GATED_TOOL_FALLBACKS[tool] ?? 'El copiloto quiere ejecutar una acción importante en tu reserva.'
}
