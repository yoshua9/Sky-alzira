import { getRaw, postRaw, withSessionToken } from './api'
import type { CopilotEntry, CopilotResponse } from '../types/copilot'

export function sendCopilotMessage(message: string, sessionToken: string): Promise<CopilotResponse> {
  return postRaw<CopilotResponse>('/copilot/message', { message }, withSessionToken(sessionToken))
}

export function confirmCopilotAction(confirmed: boolean, sessionToken: string): Promise<CopilotResponse> {
  return postRaw<CopilotResponse>('/copilot/confirm', { confirmed }, withSessionToken(sessionToken))
}

export function getCopilotHistory(sessionToken: string): Promise<CopilotEntry[]> {
  return getRaw<{ entries: CopilotEntry[] }>('/copilot/messages', withSessionToken(sessionToken)).then(
    (body) => body.entries,
  )
}
