import { useContext } from 'react'
import { SnackbarContext, type Notify } from '../components/snackbarContext'

export function useNotify(): Notify {
  const notify = useContext(SnackbarContext)
  if (!notify) throw new Error('useNotify must be used inside SnackbarProvider')
  return notify
}
