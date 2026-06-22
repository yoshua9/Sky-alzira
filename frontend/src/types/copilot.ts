export interface PendingAction {
  tool: string
  input: Record<string, unknown>
}

export type CopilotResponse =
  | { type: 'reply'; reply: string }
  | { type: 'confirmation_required'; rationale: string; pendingActions: PendingAction[]; message?: string }

// Mirrors backend's CopilotConversationService::reconstructEntries() output
// exactly — GET /copilot/messages returns this shape directly, so the panel can
// populate stores/copilot.ts from it with no translation step.
export type CopilotEntry =
  | { kind: 'user'; text: string }
  | { kind: 'assistant'; text: string }
  | { kind: 'confirmation'; tool: string; rationale: string; resolved: 'confirmed' | 'declined' | null }
