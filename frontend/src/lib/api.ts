const baseUrl = import.meta.env.VITE_API_BASE_URL as string

export class ApiError extends Error {
  readonly status: number
  readonly errorCode?: string

  constructor(status: number, message: string, errorCode?: string) {
    super(message)
    this.status = status
    this.errorCode = errorCode
  }
}

interface ApiEnvelope<T> {
  data: T
}

async function request<T>(path: string, init?: RequestInit): Promise<T> {
  const response = await fetch(`${baseUrl}${path}`, {
    ...init,
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      ...init?.headers,
    },
  })

  const body = await response.json().catch(() => null)

  if (!response.ok) {
    throw new ApiError(response.status, body?.message ?? 'Request failed', body?.errorCode)
  }

  return body as T
}

export function get<T>(path: string, headers?: HeadersInit): Promise<T> {
  return request<ApiEnvelope<T>>(path, { headers }).then((envelope) => envelope.data)
}

export function post<T>(path: string, payload?: unknown, headers?: HeadersInit): Promise<T> {
  return request<ApiEnvelope<T>>(path, {
    method: 'POST',
    body: payload ? JSON.stringify(payload) : undefined,
    headers,
  }).then((envelope) => envelope.data)
}

/**
 * For the few endpoints that don't return a {"data": ...}-wrapped Resource —
 * currently just /copilot/message and /copilot/confirm, which return their own
 * {"type": ...} shape directly from the controller.
 */
export function postRaw<T>(path: string, payload?: unknown, headers?: HeadersInit): Promise<T> {
  return request<T>(path, {
    method: 'POST',
    body: payload ? JSON.stringify(payload) : undefined,
    headers,
  })
}

/**
 * For the few GET endpoints that don't return a {"data": ...}-wrapped Resource —
 * currently just /copilot/messages, which returns its own {"entries": [...]}
 * shape directly from the controller.
 */
export function getRaw<T>(path: string, headers?: HeadersInit): Promise<T> {
  return request<T>(path, { headers })
}

export function withSessionToken(sessionToken: string | null): HeadersInit | undefined {
  return sessionToken ? { 'X-Session-Token': sessionToken } : undefined
}
