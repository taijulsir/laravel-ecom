export class ApiError extends Error {
  readonly status: number
  readonly code: string | undefined
  readonly errors: Record<string, string[]>

  constructor(
    status: number,
    message: string,
    code?: string,
    errors: Record<string, string[]> = {},
  ) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.code = code
    this.errors = errors
  }
}

type Params = Record<string, string | number | boolean | null | undefined>

const BASE = '/api/v1/'

function url(path: string, params: Params = {}) {
  const query = new URLSearchParams()
  for (const [key, value] of Object.entries(params)) {
    if (value !== undefined && value !== null && value !== '') query.set(key, String(value))
  }
  const search = query.toString()
  return BASE + path + (search ? `?${search}` : '')
}

function xsrfToken() {
  const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/)
  return match ? decodeURIComponent(match[1]) : null
}

async function send(input: string, init: RequestInit) {
  try {
    return await fetch(input, { ...init, credentials: 'include' })
  } catch {
    throw new ApiError(0, 'Unable to reach the server. Check your connection and try again.')
  }
}

const refreshCsrfCookie = () => send('/sanctum/csrf-cookie', {})

async function toError(response: Response) {
  const body = await response.json().catch(() => ({}))
  return new ApiError(
    response.status,
    body.message || `Request failed (${response.status}).`,
    body.code,
    body.errors,
  )
}

async function fetchApi(method: string, input: string, body?: unknown, retried = false) {
  const headers: Record<string, string> = {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  }

  if (method !== 'GET') {
    if (!xsrfToken()) await refreshCsrfCookie()
    const token = xsrfToken()
    if (token) headers['X-XSRF-TOKEN'] = token
  }
  let requestBody: BodyInit | undefined
  if (body instanceof FormData) {
    requestBody = body
  } else if (body !== undefined) {
    requestBody = JSON.stringify(body)
    headers['Content-Type'] = 'application/json'
  }

  const response = await send(input, { method, headers, body: requestBody })

  if (response.status === 419 && !retried) {
    await refreshCsrfCookie()
    return fetchApi(method, input, body, true)
  }
  if (!response.ok) throw await toError(response)

  return response
}

async function request<T>(method: string, input: string, body?: unknown): Promise<T> {
  const response = await fetchApi(method, input, body)
  if (response.status === 204) return undefined as T
  return (await response.json()) as T
}

export const api = {
  get: <T>(path: string, params?: Params) => request<T>('GET', url(path, params)),
  post: <T>(path: string, body?: unknown) => request<T>('POST', url(path), body),
  put: <T>(path: string, body?: unknown) => request<T>('PUT', url(path), body),
  patch: <T>(path: string, body?: unknown) => request<T>('PATCH', url(path), body),
  delete: <T = void>(path: string) => request<T>('DELETE', url(path)),

  async download(path: string, filename: string) {
    const blob = await (await fetchApi('GET', url(path))).blob()
    const link = document.createElement('a')
    link.href = URL.createObjectURL(blob)
    link.download = filename
    link.click()
    URL.revokeObjectURL(link.href)
  },
}
