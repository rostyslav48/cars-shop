import type { FieldPath, FieldValues, UseFormSetError } from 'react-hook-form'
import { ApiError } from '../api/client'

/**
 * Maps a Laravel 422 `errors` object onto form fields (D18). Messages for unknown fields and any
 * non-422 failure go to `root.server`. Returns true when the error was handled.
 */
export function applyServerErrors<T extends FieldValues>(
  error: unknown,
  setError: UseFormSetError<T>,
  fields: readonly FieldPath<T>[],
): boolean {
  if (!(error instanceof ApiError)) {
    setError('root.server', { type: 'server', message: 'Something went wrong. Try again.' })
    return false
  }
  if (error.status !== 422 || !error.errors) {
    setError('root.server', { type: 'server', message: error.message })
    return false
  }
  const rootMessages: string[] = []
  for (const [name, messages] of Object.entries(error.errors)) {
    const field = fields.find((f) => f === name)
    if (field) setError(field, { type: 'server', message: messages.join(' ') })
    else rootMessages.push(...messages)
  }
  if (rootMessages.length > 0) {
    setError('root.server', { type: 'server', message: rootMessages.join(' ') })
  }
  return true
}
