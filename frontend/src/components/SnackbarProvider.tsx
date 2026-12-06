import Alert from '@mui/material/Alert'
import Snackbar from '@mui/material/Snackbar'
import { useCallback, useMemo, useState, type ReactNode } from 'react'
import { SnackbarContext, type Notify } from './snackbarContext'

type Severity = 'success' | 'error' | 'info'
interface Message {
  key: number
  text: string
  severity: Severity
}

export function SnackbarProvider({ children }: { children: ReactNode }) {
  const [message, setMessage] = useState<Message | null>(null)
  const [open, setOpen] = useState(false)

  const show = useCallback((severity: Severity, text: string) => {
    setMessage({ key: Date.now(), text, severity })
    setOpen(true)
  }, [])

  const notify = useMemo<Notify>(
    () => ({
      success: (text) => show('success', text),
      error: (text) => show('error', text),
      info: (text) => show('info', text),
    }),
    [show],
  )

  return (
    <SnackbarContext.Provider value={notify}>
      {children}
      <Snackbar
        key={message?.key}
        open={open}
        autoHideDuration={4000}
        onClose={(_, reason) => reason !== 'clickaway' && setOpen(false)}
        anchorOrigin={{ vertical: 'bottom', horizontal: 'center' }}
      >
        <Alert severity={message?.severity ?? 'info'} variant="filled" onClose={() => setOpen(false)}>
          {message?.text}
        </Alert>
      </Snackbar>
    </SnackbarContext.Provider>
  )
}
