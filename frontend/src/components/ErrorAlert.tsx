import Alert from '@mui/material/Alert'
import AlertTitle from '@mui/material/AlertTitle'
import Button from '@mui/material/Button'
import { ApiError } from '../api/client'

interface ErrorAlertProps {
  error: Error
  onRetry: () => void
  /** Offered instead of Retry when the API rejects the (URL-supplied) filters with 422. */
  onClearFilters?: () => void
  sx?: object
}

export function ErrorAlert({ error, onRetry, onClearFilters, sx }: ErrorAlertProps) {
  const invalidFilters = onClearFilters !== undefined && error instanceof ApiError && error.status === 422
  return (
    <Alert
      sx={sx}
      severity={invalidFilters ? 'warning' : 'error'}
      action={
        <Button color="inherit" size="small" onClick={invalidFilters ? onClearFilters : onRetry}>
          {invalidFilters ? 'Clear filters' : 'Retry'}
        </Button>
      }
    >
      {invalidFilters && <AlertTitle>Some filters in the URL are not valid</AlertTitle>}
      {error.message}
    </Alert>
  )
}
