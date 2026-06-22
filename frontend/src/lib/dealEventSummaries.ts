import type { DealEvent } from '../types/dealEvent'

// Mirrors the tool_name/output shape each service actually logs to deal_events
// (docs/agent-logbook.md milestones 2/4) — one label + one summary line per tool,
// not a generic "X happened" fallback for the ones we already know about.
//
// TODO(milestone 5 — copilot): SearchInventory, GetUnitDetails, and CreateDeal
// have no entries here and fall through to the generic `toolLabel()` default in
// summarize() below. That's intentional for now — none of those three log a
// deal_events row outside the copilot's tool-calling loop yet (LockUnit is the
// first action in today's flow that does), so there's nothing to summarize.
// Revisit once the copilot actually calls them and they start showing up here.
const TOOL_LABELS: Record<string, string> = {
  LockUnit: 'Bloqueo de unidad',
  ReviewConditions: 'Revisión de condiciones',
  CreatePaymentIntent: 'Inicio de pago',
  ConfirmPayment: 'Pago confirmado',
  GenerateContractDraft: 'Borrador de contrato',
  GenerateFinalContract: 'Contrato firmado',
  IssueReceiptOrInvoice: 'Recibo emitido',
}

const currency = new Intl.NumberFormat('es-ES', { style: 'currency', currency: 'EUR' })
const dateTime = new Intl.DateTimeFormat('es-ES', { dateStyle: 'short', timeStyle: 'short' })

export function toolLabel(toolName: string): string {
  return TOOL_LABELS[toolName] ?? toolName
}

export function summarize(event: DealEvent): string {
  const out = event.output

  switch (event.toolName) {
    case 'LockUnit':
      return `Unidad ${out.unitId} bloqueada hasta las ${dateTime.format(new Date(out.lockedUntil as string))}.`
    case 'ReviewConditions':
      return 'Plan de pagos y condiciones revisados y confirmados.'
    case 'CreatePaymentIntent':
      return `Intento de pago iniciado por ${currency.format(out.amountEur as number)}.`
    case 'ConfirmPayment':
      return `Pago de ${currency.format(out.amountEur as number)} confirmado. Unidad marcada como ${out.unitStatus}.`
    case 'GenerateContractDraft':
      return 'Borrador del contrato de reserva generado.'
    case 'GenerateFinalContract':
      return `Contrato final firmado. Unidad marcada como ${out.unitStatus}.`
    case 'IssueReceiptOrInvoice':
      return 'Recibo de pago emitido.'
    default:
      return toolLabel(event.toolName)
  }
}

export function formatTimestamp(iso: string): string {
  return dateTime.format(new Date(iso))
}
