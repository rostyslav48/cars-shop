import AddIcon from '@mui/icons-material/Add'
import DeleteIcon from '@mui/icons-material/Delete'
import EditIcon from '@mui/icons-material/Edit'
import Alert from '@mui/material/Alert'
import Button from '@mui/material/Button'
import IconButton from '@mui/material/IconButton'
import Paper from '@mui/material/Paper'
import Skeleton from '@mui/material/Skeleton'
import Stack from '@mui/material/Stack'
import TablePagination from '@mui/material/TablePagination'
import Typography from '@mui/material/Typography'
import { useEffect, useState } from 'react'
import { useSearchParams } from 'react-router'
import { useDeleteStock, useDealerStock } from '../../api/stock'
import { ConfirmDeleteDialog } from '../../components/ConfirmDeleteDialog'
import { SearchField } from '../../components/SearchField'
import { useNotify } from '../../hooks/useNotify'
import { useUpdateSearchParams } from '../../hooks/useUpdateSearchParams'
import type { Dealer, Stock } from '../../types/api'
import { StockCarSummary } from './StockCarSummary'
import { StockFormDialog } from './StockFormDialog'

interface DealerStockSectionProps {
  dealer: Dealer
}

type FormTarget = { row: Stock | null } | null

const PER_PAGE_OPTIONS = [5, 10, 25, 50]

export function DealerStockSection({ dealer }: DealerStockSectionProps) {
  const notify = useNotify()
  // Search and page live in the URL (`stock_search`, `stock_page`) so a reload keeps them.
  const [searchParams] = useSearchParams()
  const search = searchParams.get('stock_search') ?? ''
  const rawPage = searchParams.get('stock_page') ?? ''
  const page = /^\d+$/.test(rawPage) && Number(rawPage) >= 1 ? Number(rawPage) : 1
  const updateSearchParams = useUpdateSearchParams()
  // A new search goes back to page 1; `replace` only for dropping an invalid or out-of-range page.
  const updateUrl = (patch: { search?: string; page?: number }, replace = false) =>
    updateSearchParams(
      (next) => {
        if (patch.search !== undefined) {
          if (patch.search) next.set('stock_search', patch.search)
          else next.delete('stock_search')
        }
        if (patch.page !== undefined && patch.page > 1) next.set('stock_page', String(patch.page))
        else if (patch.page !== undefined || patch.search !== undefined) next.delete('stock_page')
      },
      { replace },
    )
  const setPage = (next: number) => updateUrl({ page: next })
  const [perPage, setPerPage] = useState(10)
  const query = useDealerStock(dealer.id, { search, page, per_page: perPage })
  const remove = useDeleteStock()
  const [formTarget, setFormTarget] = useState<FormTarget>(null)
  const [deleteTarget, setDeleteTarget] = useState<Stock | null>(null)
  const [deleteError, setDeleteError] = useState<string | null>(null)

  const hasLinked = (dealer.manufacturers ?? []).length > 0
  const rows = query.data?.data
  const meta = query.data

  // An invalid or default `stock_page` is dropped from the address bar (replace, not push).
  const hasBadPage = searchParams.has('stock_page') && rawPage !== String(page)
  useEffect(() => {
    if (hasBadPage || (searchParams.get('stock_page') === '1')) updateUrl({ page }, true)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [hasBadPage, rawPage])

  const lastPage = meta?.last_page
  useEffect(() => {
    if (lastPage !== undefined && !query.isPlaceholderData && page > Math.max(lastPage, 1)) {
      updateUrl({ page: Math.max(lastPage, 1) }, true)
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [lastPage, page, query.isPlaceholderData])

  const closeDelete = () => {
    setDeleteTarget(null)
    setDeleteError(null)
  }

  const confirmDelete = () => {
    if (!deleteTarget) return
    remove.mutate(deleteTarget.id, {
      onSuccess: () => {
        notify.success(`Removed ${deleteTarget.car.name} from stock`)
        closeDelete()
        if (rows?.length === 1 && page > 1) setPage(page - 1)
      },
      onError: (error) => setDeleteError(error.message),
    })
  }

  return (
    <Paper variant="outlined" sx={{ p: 2 }} component="section" aria-labelledby="stock-heading" data-dealer-id={dealer.id}>
      <Stack direction="row" sx={{ justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 1, mb: 1 }}>
        <Typography id="stock-heading" variant="h6" component="h2">
          Stock
        </Typography>
        <Button
          variant="contained"
          size="small"
          startIcon={<AddIcon />}
          disabled={!hasLinked}
          onClick={() => setFormTarget({ row: null })}
        >
          Add stock
        </Button>
      </Stack>
      {!hasLinked && (
        <Alert severity="info" sx={{ mb: 1.5 }}>
          Link a manufacturer under Contracts first; a dealer can only stock cars of its linked manufacturers.
        </Alert>
      )}
      <SearchField
        label="Search cars"
        value={search}
        onChange={(value) => updateUrl({ search: value.trim() })}
      />

      {query.error && !rows ? (
        <Alert
          severity="error"
          sx={{ mt: 2 }}
          action={
            <Button color="inherit" size="small" onClick={() => void query.refetch()}>
              Retry
            </Button>
          }
        >
          {query.error.message}
        </Alert>
      ) : (
        <Stack spacing={1} sx={{ mt: 2, opacity: query.isFetching && !query.isPending ? 0.6 : 1 }} data-testid="stock-list">
          {query.isPending && Array.from({ length: 3 }, (_, i) => <Skeleton key={i} variant="rounded" height={72} />)}
          {rows?.map((row) => (
            <Paper key={row.id} variant="outlined" sx={{ p: 1.5, display: 'flex', gap: 1, alignItems: 'flex-start' }} data-testid="stock-row">
              <StockCarSummary car={row.car} count={row.count} priceCents={row.price_cents} />
              <Stack direction="row" sx={{ flexShrink: 0 }}>
                <IconButton aria-label={`Edit stock of ${row.car.name}`} size="small" onClick={() => setFormTarget({ row })}>
                  <EditIcon fontSize="small" />
                </IconButton>
                <IconButton aria-label={`Remove ${row.car.name} from stock`} size="small" onClick={() => setDeleteTarget(row)}>
                  <DeleteIcon fontSize="small" />
                </IconButton>
              </Stack>
            </Paper>
          ))}
          {rows?.length === 0 && (
            <Typography color="text.secondary" sx={{ py: 2, textAlign: 'center' }}>
              {search ? 'No stock matches your search.' : 'No stock yet.'}
            </Typography>
          )}
        </Stack>
      )}

      {meta && meta.total > 0 && (
        <TablePagination
          component="div"
          count={meta.total}
          page={meta.current_page - 1}
          rowsPerPage={perPage}
          rowsPerPageOptions={PER_PAGE_OPTIONS}
          onPageChange={(_, next) => setPage(next + 1)}
          onRowsPerPageChange={(event) => {
            setPerPage(Number(event.target.value))
            setPage(1)
          }}
          labelRowsPerPage="Rows"
          sx={{
            '.MuiTablePagination-toolbar': { flexWrap: 'wrap', justifyContent: 'flex-end', px: 0 },
            '.MuiTablePagination-spacer': { display: { xs: 'none', sm: 'block' } },
          }}
        />
      )}

      {formTarget && <StockFormDialog dealer={dealer} row={formTarget.row} onClose={() => setFormTarget(null)} />}
      <ConfirmDeleteDialog
        open={deleteTarget !== null}
        title="Remove from stock"
        message={`Remove ${deleteTarget?.car.name ?? ''} from ${dealer.name}'s stock?`}
        confirmLabel="Remove"
        pending={remove.isPending}
        error={deleteError}
        onConfirm={confirmDelete}
        onClose={closeDelete}
      />
    </Paper>
  )
}
