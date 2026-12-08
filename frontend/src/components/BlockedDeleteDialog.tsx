import ExpandMoreIcon from '@mui/icons-material/ExpandMore'
import Accordion from '@mui/material/Accordion'
import AccordionDetails from '@mui/material/AccordionDetails'
import AccordionSummary from '@mui/material/AccordionSummary'
import Alert from '@mui/material/Alert'
import Button from '@mui/material/Button'
import CircularProgress from '@mui/material/CircularProgress'
import Dialog from '@mui/material/Dialog'
import DialogActions from '@mui/material/DialogActions'
import DialogContent from '@mui/material/DialogContent'
import DialogContentText from '@mui/material/DialogContentText'
import DialogTitle from '@mui/material/DialogTitle'
import Paper from '@mui/material/Paper'
import Stack from '@mui/material/Stack'
import Typography from '@mui/material/Typography'
import useMediaQuery from '@mui/material/useMediaQuery'
import { useTheme } from '@mui/material/styles'
import { useState, type ReactNode } from 'react'
import { ApiError } from '../api/client'
import { useBulkDeleteStock } from '../api/stock'
import { StockCarSummary } from '../features/stock/StockCarSummary'
import { useNotify } from '../hooks/useNotify'
import type { BlockingGroup } from '../types/api'

export interface BlockedDeleteDialogProps {
  open: boolean
  blocking: BlockingGroup[]
  title?: string
  /** Says which action is blocked and what happens after the rows are deleted. */
  message?: ReactNode
  /** Manufacturer shown on the cards (the `409` rows carry no manufacturer). */
  manufacturerName?: string
  /** The action repeated after the rows are deleted, e.g. `delete car`; named on the confirm button. */
  actionLabel?: string
  /** Repeats the blocked action once the rows are gone; rejects with the original `ApiError`. */
  retry?: () => Promise<unknown>
  /** The retry succeeded. */
  onResolved?: () => void
  /** The retry was blocked again; new stock appeared in between. */
  onBlockedAgain?: (blocking: BlockingGroup[]) => void
  onClose: () => void
}

const rowsLabel = (count: number) => `${count} ${count === 1 ? 'row' : 'rows'}`

/** D17: the dealers' stock that blocks a delete/unlink, with a way to clear it in place and retry. */
export function BlockedDeleteDialog({
  open,
  blocking,
  title = 'Cannot delete',
  message = 'This item is still in dealer stock.',
  manufacturerName,
  actionLabel,
  retry,
  onResolved,
  onBlockedAgain,
  onClose,
}: BlockedDeleteDialogProps) {
  const theme = useTheme()
  const fullScreen = useMediaQuery(theme.breakpoints.down('sm'))
  const notify = useNotify()
  const bulkDelete = useBulkDeleteStock()
  const [pending, setPending] = useState(false)
  const [error, setError] = useState<string | null>(null)

  const ids = blocking.flatMap((group) => group.stock.map((row) => row.id))

  const close = () => {
    setError(null)
    onClose()
  }

  const confirm = async () => {
    setPending(true)
    setError(null)
    try {
      try {
        await bulkDelete.mutateAsync(ids)
      } catch (failure) {
        // 404/422: some rows were already removed elsewhere; the retry below shows what is left.
        const stale = failure instanceof ApiError && (failure.status === 404 || failure.status === 422)
        if (!stale) throw failure
      }
      if (retry) {
        try {
          await retry()
        } catch (failure) {
          if (failure instanceof ApiError && failure.status === 409) {
            notify.info('More stock appeared in the meantime; review the new list.')
            onBlockedAgain?.(failure.blocking ?? [])
            return
          }
          throw failure
        }
      }
      onResolved?.()
      close()
    } catch (failure) {
      setError(failure instanceof Error ? failure.message : 'Something went wrong. Try again.')
    } finally {
      setPending(false)
    }
  }

  return (
    <Dialog open={open} onClose={pending ? undefined : close} maxWidth="sm" fullWidth fullScreen={fullScreen}>
      <DialogTitle sx={{ overflowWrap: 'anywhere' }}>{title}</DialogTitle>
      <DialogContent>
        <DialogContentText component="div" sx={{ mb: 2 }}>
          {message}
        </DialogContentText>
        {blocking.map((group) => (
          <Accordion
            key={`${blocking.length}-${group.dealer.id}`}
            defaultExpanded={blocking.length === 1}
            disableGutters
            variant="outlined"
            data-testid="blocking-dealer"
          >
            <AccordionSummary expandIcon={<ExpandMoreIcon />}>
              <Typography sx={{ overflowWrap: 'anywhere' }}>
                <strong>{group.dealer.name}</strong> · {rowsLabel(group.stock.length)}
              </Typography>
            </AccordionSummary>
            <AccordionDetails>
              <Stack spacing={1}>
                {group.stock.map((row) => (
                  <Paper key={row.id} variant="outlined" sx={{ p: 1.5, display: 'flex' }} data-testid="blocking-row">
                    <StockCarSummary
                      car={row.car}
                      count={row.count}
                      priceCents={row.price_cents}
                      manufacturerName={manufacturerName}
                    />
                  </Paper>
                ))}
              </Stack>
            </AccordionDetails>
          </Accordion>
        ))}
        {error && (
          <Alert severity="error" sx={{ mt: 2 }}>
            {error}
          </Alert>
        )}
      </DialogContent>
      <DialogActions>
        <Button onClick={close} disabled={pending}>
          Cancel
        </Button>
        <Button
          color="error"
          variant="contained"
          onClick={() => void confirm()}
          disabled={pending || ids.length === 0}
          startIcon={pending ? <CircularProgress size={16} color="inherit" /> : undefined}
        >
          {actionLabel ? `Delete stock rows and ${actionLabel}` : 'Delete these stock rows'}
        </Button>
      </DialogActions>
    </Dialog>
  )
}
