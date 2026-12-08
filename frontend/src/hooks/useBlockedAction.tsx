import { useCallback, useState, type ReactNode } from 'react'
import { ApiError } from '../api/client'
import { BlockedDeleteDialog } from '../components/BlockedDeleteDialog'
import type { BlockingGroup } from '../types/api'

export interface BlockedActionConfig {
  title: string
  message: ReactNode
  manufacturerName?: string
  /** The blocked action in lower case, e.g. `delete car`; the button reads "Delete stock rows and …". */
  actionLabel: string
  /** Repeats the blocked delete/unlink call (use `mutateAsync` so it rejects with the `ApiError`). */
  retry: () => Promise<unknown>
  /** Runs after the retry succeeded (toast, page adjustment). */
  onResolved?: () => void
}

interface State {
  blocking: BlockingGroup[]
  config: BlockedActionConfig
}

/**
 * Wires the 409 popup to a blocked action: call `handleError` from the action's error handler; when
 * it returns true render `dialog` once in the component.
 */
export function useBlockedAction() {
  const [state, setState] = useState<State | null>(null)
  const [open, setOpen] = useState(false)

  const handleError = useCallback((error: unknown, config: BlockedActionConfig): boolean => {
    if (!(error instanceof ApiError) || error.status !== 409) return false
    setState({ blocking: error.blocking ?? [], config })
    setOpen(true)
    return true
  }, [])

  const dialog = (
    <BlockedDeleteDialog
      open={open}
      blocking={state?.blocking ?? []}
      title={state?.config.title}
      message={state?.config.message}
      manufacturerName={state?.config.manufacturerName}
      actionLabel={state?.config.actionLabel}
      retry={state?.config.retry}
      onResolved={state?.config.onResolved}
      onBlockedAgain={(blocking) => setState((current) => (current ? { ...current, blocking } : current))}
      onClose={() => setOpen(false)}
    />
  )

  return { handleError, dialog }
}
