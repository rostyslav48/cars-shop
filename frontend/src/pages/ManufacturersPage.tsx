import AddIcon from '@mui/icons-material/Add'
import DeleteIcon from '@mui/icons-material/Delete'
import EditIcon from '@mui/icons-material/Edit'
import Button from '@mui/material/Button'
import IconButton from '@mui/material/IconButton'
import Stack from '@mui/material/Stack'
import Typography from '@mui/material/Typography'
import { useCallback, useEffect, useState } from 'react'
import { ApiError } from '../api/client'
import { useDeleteManufacturer, useManufacturers } from '../api/manufacturers'
import { BlockedDeleteDialog } from '../components/BlockedDeleteDialog'
import { ConfirmDeleteDialog } from '../components/ConfirmDeleteDialog'
import { DataTable, type Column } from '../components/DataTable'
import { SearchField } from '../components/SearchField'
import { SortSelect, type SortOption } from '../components/SortSelect'
import { ManufacturerFormDialog } from '../features/manufacturers/ManufacturerFormDialog'
import { useListParams } from '../hooks/useListParams'
import { useNotify } from '../hooks/useNotify'
import type { BlockingGroup, Manufacturer } from '../types/api'

const FILTER_KEYS = ['search'] as const
const SORT_OPTIONS: readonly SortOption[] = [
  { value: 'name', label: 'Name (A–Z)' },
  { value: '-name', label: 'Name (Z–A)' },
]

const ALLOWED_SORTS = SORT_OPTIONS.map((option) => option.value)

type FormTarget = { manufacturer: Manufacturer | null } | null

export function ManufacturersPage() {
  const notify = useNotify()
  const list = useListParams({ filterKeys: FILTER_KEYS, defaultSort: 'name', allowedSorts: ALLOWED_SORTS })
  const { filters, sort, page, apiParams, setFilters, setSort, setPage, setPerPage } = list
  const handleSearch = useCallback((search: string) => setFilters({ search }, { replace: true }), [setFilters])
  const query = useManufacturers(apiParams)
  const remove = useDeleteManufacturer()

  const [formTarget, setFormTarget] = useState<FormTarget>(null)
  const [deleteTarget, setDeleteTarget] = useState<Manufacturer | null>(null)
  const [deleteError, setDeleteError] = useState<string | null>(null)
  const [blocking, setBlocking] = useState<BlockingGroup[] | null>(null)

  // The requested page no longer exists (e.g. the last row of the last page was removed).
  const lastPage = query.data?.meta.last_page
  useEffect(() => {
    if (lastPage !== undefined && !query.isPlaceholderData && page > Math.max(lastPage, 1)) {
      setPage(Math.max(lastPage, 1))
    }
  }, [lastPage, page, query.isPlaceholderData, setPage])

  const closeDelete = () => {
    setDeleteTarget(null)
    setDeleteError(null)
  }

  const confirmDelete = () => {
    if (!deleteTarget) return
    remove.mutate(deleteTarget.id, {
      onSuccess: () => {
        notify.success(`Deleted ${deleteTarget.name}`)
        closeDelete()
        if (query.data?.data.length === 1 && page > 1) setPage(page - 1)
      },
      onError: (error) => {
        if (error instanceof ApiError && error.status === 409) {
          closeDelete()
          setBlocking(error.blocking ?? [])
        } else {
          setDeleteError(error.message)
        }
      },
    })
  }

  const columns: Column<Manufacturer>[] = [
    { key: 'name', header: 'Name', render: (row) => row.name },
    {
      key: 'actions',
      header: 'Actions',
      align: 'right',
      width: 140,
      render: (row) => (
        <>
          <IconButton aria-label={`Edit ${row.name}`} onClick={() => setFormTarget({ manufacturer: row })}>
            <EditIcon fontSize="small" />
          </IconButton>
          <IconButton aria-label={`Delete ${row.name}`} onClick={() => setDeleteTarget(row)}>
            <DeleteIcon fontSize="small" />
          </IconButton>
        </>
      ),
    },
  ]

  return (
    <Stack spacing={2}>
      <Stack direction="row" sx={{ justifyContent: "space-between", alignItems: "center", flexWrap: "wrap", gap: 1 }}>
        <Typography variant="h4" component="h1">
          Manufacturers
        </Typography>
        <Button variant="contained" startIcon={<AddIcon />} onClick={() => setFormTarget({ manufacturer: null })}>
          Add manufacturer
        </Button>
      </Stack>

      <Stack direction={{ xs: "column", sm: "row" }} spacing={2}>
        <SearchField value={filters.search} onChange={handleSearch} />
        <SortSelect value={sort} options={SORT_OPTIONS} onChange={setSort} />
      </Stack>

      <DataTable
        columns={columns}
        rows={query.data?.data}
        getRowId={(row) => row.id}
        meta={query.data?.meta}
        isLoading={query.isPending}
        isFetching={query.isFetching}
        error={query.error}
        onRetry={() => void query.refetch()}
        onPageChange={setPage}
        onPerPageChange={setPerPage}
        emptyMessage={filters.search ? 'No manufacturers match your search.' : 'No manufacturers yet.'}
      />

      {formTarget && (
        <ManufacturerFormDialog manufacturer={formTarget.manufacturer} onClose={() => setFormTarget(null)} />
      )}
      <ConfirmDeleteDialog
        open={deleteTarget !== null}
        title="Delete manufacturer"
        message={`Delete ${deleteTarget?.name ?? ''}? This also removes its cars.`}
        pending={remove.isPending}
        error={deleteError}
        onConfirm={confirmDelete}
        onClose={closeDelete}
      />
      <BlockedDeleteDialog open={blocking !== null} blocking={blocking ?? []} onClose={() => setBlocking(null)} />
    </Stack>
  )
}
