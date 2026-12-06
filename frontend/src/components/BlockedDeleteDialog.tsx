import Button from '@mui/material/Button'
import Dialog from '@mui/material/Dialog'
import DialogActions from '@mui/material/DialogActions'
import DialogContent from '@mui/material/DialogContent'
import DialogContentText from '@mui/material/DialogContentText'
import DialogTitle from '@mui/material/DialogTitle'
import type { BlockingGroup } from '../types/api'

interface BlockedDeleteDialogProps {
  open: boolean
  blocking: BlockingGroup[]
  onClose: () => void
}

/** Placeholder; F4 replaces it with the accordion popup that offers bulk delete. */
export function BlockedDeleteDialog({ open, blocking, onClose }: BlockedDeleteDialogProps) {
  return (
    <Dialog open={open} onClose={onClose} maxWidth="xs" fullWidth>
      <DialogTitle>Cannot delete</DialogTitle>
      <DialogContent>
        <DialogContentText>
          This item is used in dealer stock — handled in F4
        </DialogContentText>
        <ul>
          {blocking.map((group) => (
            <li key={group.dealer.id}>{group.dealer.name}</li>
          ))}
        </ul>
      </DialogContent>
      <DialogActions>
        <Button onClick={onClose}>Close</Button>
      </DialogActions>
    </Dialog>
  )
}
