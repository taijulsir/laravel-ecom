import { ApiError } from './api'

export function fieldError(error: Error | null, name: string) {
  if (error instanceof ApiError) return error.errors[name]?.[0]
  return undefined
}
