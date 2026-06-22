export interface DealEvent {
  id: number
  toolName: string
  input: Record<string, unknown>
  output: Record<string, unknown>
  createdAt: string
}
