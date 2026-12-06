import ArrowBackIcon from '@mui/icons-material/ArrowBack'
import DeleteIcon from '@mui/icons-material/Delete'
import EditIcon from '@mui/icons-material/Edit'
import Alert from '@mui/material/Alert'
import Button from '@mui/material/Button'
import Paper from '@mui/material/Paper'
import Skeleton from '@mui/material/Skeleton'
import Stack from '@mui/material/Stack'
import Tooltip from '@mui/material/Tooltip'
import Typography from '@mui/material/Typography'
import { useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router'
import { ApiError } from '../api/client'
import { useDealer, useDeleteDealer } from '../api/dealers'
import { ConfirmDeleteDialog } from '../components/ConfirmDeleteDialog'
import { DealerContracts } from '../features/dealers/DealerContracts'
import { DealerFormDialog } from '../features/dealers/DealerFormDialog'
import { DealerStockSection } from '../features/stock/DealerStockSection'
import { useDocumentTitle } from '../hooks/useDocumentTitle'
import { useNotify } from '../hooks/useNotify'
import { CARS_HINT } from '../lib/carsHint'

export function DealerDetailPage() {
  const { id: rawId } = useParams()
  const id = rawId !== undefined && /^\d+$/.test(rawId) ? Number(rawId) : 0
  const navigate = useNavigate()
  const notify = useNotify()
  const query = useDealer(id)
  useDocumentTitle(query.data?.name ?? 'Dealer')
  const remove = useDeleteDealer()
  const [editing, setEditing] = useState(false)
  const [deleting, setDeleting] = useState(false)
  const [deleteError, setDeleteError] = useState<string | null>(null)

  const back = (
    <Button component={Link} to="/dealers" startIcon={<ArrowBackIcon />} sx={{ alignSelf: 'flex-start' }}>
      All dealers
    </Button>
  )

  if (query.isPending) {
    return (
      <Stack spacing={2}>
        {back}
        <Skeleton variant="rounded" height={120} />
      </Stack>
    )
  }

  if (query.error || !query.data) {
    const notFound = query.error instanceof ApiError && query.error.status === 404
    return (
      <Stack spacing={2}>
        {back}
        <Alert
          severity={notFound ? 'warning' : 'error'}
          action={
            notFound ? undefined : (
              <Button color="inherit" size="small" onClick={() => void query.refetch()}>
                Retry
              </Button>
            )
          }
        >
          {notFound ? 'This dealer does not exist (it may have been deleted).' : query.error?.message}
        </Alert>
      </Stack>
    )
  }

  const dealer = query.data

  const confirmDelete = () => {
    remove.mutate(dealer.id, {
      onSuccess: () => {
        notify.success(`Deleted ${dealer.name}`)
        void navigate('/dealers', { replace: true })
      },
      onError: (error) => setDeleteError(error.message),
    })
  }

  return (
    <Stack spacing={2}>
      {back}
      <Paper variant="outlined" sx={{ p: 2 }}>
        <Stack direction="row" sx={{ justifyContent: 'space-between', alignItems: 'flex-start', flexWrap: 'wrap', gap: 1 }}>
          <div>
            <Typography variant="h4" component="h1">
              {dealer.name}
            </Typography>
            <Typography color="text.secondary">
              {dealer.city}, {dealer.country}
            </Typography>
            <Typography variant="body2" sx={{ mt: 1 }}>
              {dealer.employees_count} employees ·{' '}
              <Tooltip title={CARS_HINT} describeChild>
                <span tabIndex={0} style={{ cursor: 'help', borderBottom: '1px dotted' }}>
                  {dealer.cars_count ?? 0} {dealer.cars_count === 1 ? 'car' : 'cars'}
                </span>
              </Tooltip>
            </Typography>
          </div>
          <Stack direction="row" spacing={1}>
            <Button startIcon={<EditIcon />} onClick={() => setEditing(true)}>
              Edit
            </Button>
            <Button color="error" startIcon={<DeleteIcon />} onClick={() => setDeleting(true)}>
              Delete
            </Button>
          </Stack>
        </Stack>
      </Paper>

      <DealerContracts dealer={dealer} />
      <DealerStockSection dealer={dealer} />

      {editing && <DealerFormDialog dealer={dealer} onClose={() => setEditing(false)} />}
      <ConfirmDeleteDialog
        open={deleting}
        title="Delete dealer"
        message={`Delete ${dealer.name}? Its manufacturer contracts and all of its stock are deleted with it. This cannot be undone.`}
        pending={remove.isPending}
        error={deleteError}
        onConfirm={confirmDelete}
        onClose={() => {
          setDeleting(false)
          setDeleteError(null)
        }}
      />
    </Stack>
  )
}
