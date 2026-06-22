import { ApiError } from './api'

// Mirrors the errorCode values TransactionalPreconditionException emits across
// LockUnit/ReviewConditions/CreatePaymentIntent/ConfirmPayment (backend
// docs/agent-logbook.md). Each one is a specific, named precondition failure —
// shown verbatim to the user instead of a generic "something went wrong".
const DEAL_ERROR_MESSAGES: Record<string, string> = {
  deal_not_in_draft: 'Esta reserva ya no está en su estado inicial — puede que ya la hayas bloqueado antes.',
  unit_not_available: 'Esta unidad ya no está disponible: alguien más la ha bloqueado primero.',
  deal_not_locking: 'Esta reserva no está en el paso de bloqueo en este momento.',
  conditions_not_reviewed: 'Antes de pagar tienes que revisar y confirmar las condiciones.',
  unit_lock_no_longer_valid: 'El bloqueo temporal de tu unidad ha caducado. Vuelve a intentarlo desde el listado.',
  payment_not_initialized: 'Todavía no se ha iniciado el pago de esta reserva.',
  deal_not_payment_pending: 'Esta reserva no está esperando un pago en este momento.',
  idempotency_key_mismatch: 'Ya se confirmó un pago distinto para esta reserva.',
  deal_not_paid: 'Esta reserva todavía no está pagada.',
  deal_not_eligible_for_receipt: 'Esta reserva todavía no está pagada, no se puede emitir el recibo.',
  document_already_exists: 'Ese documento ya se había generado para esta reserva.',
  // Copilot-specific (milestone 5) — kept in this same map since describeApiError()
  // is already generic over any ApiError, regardless of which endpoint threw it.
  copilot_disabled: 'El copiloto no está habilitado en este entorno todavía.',
  no_pending_action: 'No hay ninguna acción del copiloto pendiente de confirmar.',
  missing_session_token: 'Falta la sesión del copiloto — recarga la página e inténtalo de nuevo.',
}

export function describeApiError(error: unknown): string {
  if (error instanceof ApiError) {
    if (error.errorCode && DEAL_ERROR_MESSAGES[error.errorCode]) {
      return DEAL_ERROR_MESSAGES[error.errorCode]
    }
    return error.message
  }

  return error instanceof Error ? error.message : 'Ha ocurrido un error inesperado.'
}
