import AddIcon from '@mui/icons-material/Add'
import FilterListIcon from '@mui/icons-material/FilterList'
import Alert from '@mui/material/Alert'
import Box from '@mui/material/Box'
import Button from '@mui/material/Button'
import Checkbox from '@mui/material/Checkbox'
import Chip from '@mui/material/Chip'
import Collapse from '@mui/material/Collapse'
import FormControl from '@mui/material/FormControl'
import FormControlLabel from '@mui/material/FormControlLabel'
import InputLabel from '@mui/material/InputLabel'
import MenuItem from '@mui/material/MenuItem'
import Paper from '@mui/material/Paper'
import Select from '@mui/material/Select'
import Skeleton from '@mui/material/Skeleton'
import Stack from '@mui/material/Stack'
import TablePagination from '@mui/material/TablePagination'
import Typography from '@mui/material/Typography'
import useMediaQuery from '@mui/material/useMediaQuery'
import { useTheme } from '@mui/material/styles'
import { useCallback, useEffect, useId, useState } from 'react'
import { useCars, useDeleteCar } from '../api/cars'
import { ApiError } from '../api/client'
import { useDealerName } from '../api/dealers'
import { useEnums } from '../api/enums'
import { useManufacturerOptions } from '../api/manufacturers'
import { BlockedDeleteDialog } from '../components/BlockedDeleteDialog'
import { ConfirmDeleteDialog } from '../components/ConfirmDeleteDialog'
import { SearchField } from '../components/SearchField'
import { SortSelect, type SortOption } from '../components/SortSelect'
import { CarCard } from '../features/cars/CarCard'
import { CarFormDialog } from '../features/cars/CarFormDialog'
import { DealerFilter } from '../features/cars/DealerFilter'
import { PriceRangeFilter } from '../features/cars/PriceRangeFilter'
import { useListParams } from '../hooks/useListParams'
import { useNotify } from '../hooks/useNotify'
import { formatCents } from '../lib/formatCents'
import type { BlockingGroup, Car, EnumOption, IdName } from '../types/api'

const FILTER_KEYS = [
  'search',
  'manufacturer_id',
  'dealer_id',
  'size',
  'color',
  'engine_type',
  'in_stock',
  'price_min_cents',
  'price_max_cents',
] as const

const SORT_OPTIONS: readonly SortOption[] = [
  { value: 'name', label: 'Name (A–Z)' },
  { value: '-name', label: 'Name (Z–A)' },
  { value: 'price', label: 'Price (low to high)' },
  { value: '-price', label: 'Price (high to low)' },
  { value: '-created_at', label: 'Newest first' },
  { value: 'created_at', label: 'Oldest first' },
]
const ALLOWED_SORTS = SORT_OPTIONS.map((option) => option.value)
const PER_PAGE_OPTIONS = [6, 12, 24, 48]

type FormTarget = { car: Car | null } | null

interface FilterSelectProps {
  label: string
  value: string
  options: readonly { value: string | number; label: string }[]
  onChange: (value: string) => void
}

function FilterSelect({ label, value, options, onChange }: FilterSelectProps) {
  const id = useId()
  const known = options.some((o) => String(o.value) === value)
  return (
    <FormControl size="small" sx={{ minWidth: 150 }}>
      <InputLabel id={`${id}-label`}>
        {label}
      </InputLabel>
      <Select
        labelId={`${id}-label`}
        label={label}
        value={known ? value : ''}
        onChange={(event) => onChange(event.target.value)}
      >
        <MenuItem value="">
          <em>Any</em>
        </MenuItem>
        {options.map((o) => (
          <MenuItem key={o.value} value={String(o.value)}>
            {o.label}
          </MenuItem>
        ))}
      </Select>
    </FormControl>
  )
}

const labelOf = (options: readonly EnumOption[] | undefined, value: string) =>
  options?.find((o) => o.value === value)?.label ?? value

const centsLabel = (cents: string) => formatCents(Number(cents))

export function CarsPage() {
  const notify = useNotify()
  const theme = useTheme()
  const isDesktop = useMediaQuery(theme.breakpoints.up('md'))
  const [filtersOpen, setFiltersOpen] = useState(false)

  const list = useListParams({
    filterKeys: FILTER_KEYS,
    defaultSort: 'name',
    allowedSorts: ALLOWED_SORTS,
    defaultPerPage: 12,
  })
  const { filters, sort, page, perPage, apiParams, setFilters, setSort, setPage, setPerPage } = list

  const query = useCars(apiParams)
  const remove = useDeleteCar()
  const enums = useEnums()
  const manufacturers = useManufacturerOptions()

  const [pickedDealer, setPickedDealer] = useState<IdName | null>(null)
  const dealerId = /^\d+$/.test(filters.dealer_id) ? Number(filters.dealer_id) : null
  const fetchedDealer = useDealerName(dealerId !== null && pickedDealer?.id !== dealerId ? dealerId : null)
  const dealerName =
    pickedDealer && pickedDealer.id === dealerId ? pickedDealer.name : fetchedDealer.data?.name

  const handleSearch = useCallback((search: string) => setFilters({ search }, { replace: true }), [setFilters])
  const handlePrice = useCallback(
    (range: { price_min_cents: string; price_max_cents: string }) => setFilters(range, { replace: true }),
    [setFilters],
  )

  const [formTarget, setFormTarget] = useState<FormTarget>(null)
  const [deleteTarget, setDeleteTarget] = useState<Car | null>(null)
  const [deleteError, setDeleteError] = useState<string | null>(null)
  const [blocking, setBlocking] = useState<BlockingGroup[] | null>(null)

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

  const chips: { key: string; label: string; clear: Partial<Record<(typeof FILTER_KEYS)[number], string>> }[] = []
  if (filters.search) chips.push({ key: 'search', label: `Search: ${filters.search}`, clear: { search: '' } })
  if (filters.manufacturer_id) {
    const name = manufacturers.data?.find((m) => String(m.id) === filters.manufacturer_id)?.name
    chips.push({
      key: 'manufacturer_id',
      label: `Manufacturer: ${name ?? `#${filters.manufacturer_id}`}`,
      clear: { manufacturer_id: '' },
    })
  }
  if (filters.dealer_id) {
    chips.push({
      key: 'dealer_id',
      label: `Dealer: ${dealerName ?? `#${filters.dealer_id}`}`,
      clear: { dealer_id: '' },
    })
  }
  if (filters.size) chips.push({ key: 'size', label: `Size: ${labelOf(enums.data?.sizes, filters.size)}`, clear: { size: '' } })
  if (filters.color) chips.push({ key: 'color', label: `Colour: ${labelOf(enums.data?.colors, filters.color)}`, clear: { color: '' } })
  if (filters.engine_type) {
    chips.push({
      key: 'engine_type',
      label: `Engine: ${labelOf(enums.data?.engine_types, filters.engine_type)}`,
      clear: { engine_type: '' },
    })
  }
  if (filters.in_stock) chips.push({ key: 'in_stock', label: 'In stock', clear: { in_stock: '' } })
  if (filters.price_min_cents) {
    chips.push({ key: 'price_min_cents', label: `Min ${centsLabel(filters.price_min_cents)}`, clear: { price_min_cents: '' } })
  }
  if (filters.price_max_cents) {
    chips.push({ key: 'price_max_cents', label: `Max ${centsLabel(filters.price_max_cents)}`, clear: { price_max_cents: '' } })
  }

  const clearAll = () =>
    setFilters({
      search: '',
      manufacturer_id: '',
      dealer_id: '',
      size: '',
      color: '',
      engine_type: '',
      in_stock: '',
      price_min_cents: '',
      price_max_cents: '',
    })

  const cars = query.data?.data
  const meta = query.data?.meta
  const hasFilters = chips.length > 0

  return (
    <Stack spacing={2}>
      <Stack direction="row" sx={{ justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 1 }}>
        <Typography variant="h4" component="h1">
          Cars
        </Typography>
        <Button variant="contained" startIcon={<AddIcon />} onClick={() => setFormTarget({ car: null })}>
          Add car
        </Button>
      </Stack>

      <Stack direction={{ xs: 'column', sm: 'row' }} spacing={2} sx={{ alignItems: { sm: 'center' } }}>
        <SearchField value={filters.search} onChange={handleSearch} />
        <SortSelect value={sort} options={SORT_OPTIONS} onChange={setSort} />
        {!isDesktop && (
          <Button
            startIcon={<FilterListIcon />}
            onClick={() => setFiltersOpen((open) => !open)}
            aria-expanded={filtersOpen}
            aria-controls="car-filters"
          >
            {filtersOpen ? 'Hide filters' : 'Filters'}
            {hasFilters ? ` (${chips.length})` : ''}
          </Button>
        )}
      </Stack>

      <Collapse in={isDesktop || filtersOpen} unmountOnExit={false}>
        <Box id="car-filters" component="section" aria-label="Filters">
          <Stack direction="row" useFlexGap sx={{ flexWrap: 'wrap', gap: 2, alignItems: 'flex-start' }}>
            <FilterSelect
              label="Manufacturer"
              value={filters.manufacturer_id}
              options={(manufacturers.data ?? []).map((m) => ({ value: m.id, label: m.name }))}
              onChange={(value) => setFilters({ manufacturer_id: value })}
            />
            <DealerFilter
              value={filters.dealer_id}
              selectedName={dealerName}
              onChange={(id, dealer) => {
                setPickedDealer(dealer)
                setFilters({ dealer_id: id })
              }}
            />
            <FilterSelect
              label="Size"
              value={filters.size}
              options={enums.data?.sizes ?? []}
              onChange={(value) => setFilters({ size: value })}
            />
            <FilterSelect
              label="Colour"
              value={filters.color}
              options={enums.data?.colors ?? []}
              onChange={(value) => setFilters({ color: value })}
            />
            <FilterSelect
              label="Engine type"
              value={filters.engine_type}
              options={enums.data?.engine_types ?? []}
              onChange={(value) => setFilters({ engine_type: value })}
            />
            <PriceRangeFilter
              minCents={filters.price_min_cents}
              maxCents={filters.price_max_cents}
              onChange={handlePrice}
            />
            <FormControlLabel
              label="In stock"
              control={
                <Checkbox
                  checked={filters.in_stock === '1'}
                  onChange={(event) => setFilters({ in_stock: event.target.checked ? '1' : '' })}
                />
              }
            />
          </Stack>
        </Box>
      </Collapse>

      {hasFilters && (
        <Stack direction="row" useFlexGap sx={{ flexWrap: 'wrap', gap: 1, alignItems: 'center' }} data-testid="active-filters">
          {chips.map((chip) => (
            <Chip key={chip.key} label={chip.label} onDelete={() => setFilters(chip.clear)} />
          ))}
          <Button size="small" onClick={clearAll}>
            Clear filters
          </Button>
        </Stack>
      )}

      {query.error && !cars ? (
        <Alert
          severity="error"
          action={
            <Button color="inherit" size="small" onClick={() => void query.refetch()}>
              Retry
            </Button>
          }
        >
          {query.error.message}
        </Alert>
      ) : (
        <Paper variant="outlined" sx={{ p: 2 }}>
          {query.error && (
            <Alert
              severity="error"
              sx={{ mb: 2 }}
              action={
                <Button color="inherit" size="small" onClick={() => void query.refetch()}>
                  Retry
                </Button>
              }
            >
              {query.error.message}
            </Alert>
          )}
          <Box
            sx={{
              display: 'grid',
              gap: 2,
              gridTemplateColumns: { xs: '1fr', sm: 'repeat(2, 1fr)', md: 'repeat(3, 1fr)', lg: 'repeat(4, 1fr)' },
              opacity: query.isFetching && !query.isPending ? 0.6 : 1,
              transition: 'opacity 150ms',
            }}
            data-testid="car-grid"
          >
            {query.isPending &&
              Array.from({ length: 6 }, (_, index) => (
                <Skeleton key={index} variant="rounded" height={200} data-testid="card-skeleton" />
              ))}
            {cars?.map((car) => (
              <CarCard
                key={car.id}
                car={car}
                enums={enums.data}
                onEdit={(target) => setFormTarget({ car: target })}
                onDelete={setDeleteTarget}
              />
            ))}
          </Box>
          {cars?.length === 0 && (
            <Typography color="text.secondary" sx={{ textAlign: 'center', py: 4 }}>
              {hasFilters ? 'No cars match your filters.' : 'No cars yet.'}
            </Typography>
          )}
          <TablePagination
            component="div"
            count={meta?.total ?? 0}
            page={meta ? meta.current_page - 1 : 0}
            rowsPerPage={perPage}
            rowsPerPageOptions={PER_PAGE_OPTIONS.includes(perPage) ? PER_PAGE_OPTIONS : [...PER_PAGE_OPTIONS, perPage].sort((a, b) => a - b)}
            onPageChange={(_, next) => setPage(next + 1)}
            onRowsPerPageChange={(event) => setPerPage(Number(event.target.value))}
            labelRowsPerPage="Cars"
            sx={{
              '.MuiTablePagination-toolbar': { flexWrap: 'wrap', justifyContent: 'flex-end', px: 1 },
              '.MuiTablePagination-spacer': { display: { xs: 'none', sm: 'block' } },
            }}
          />
        </Paper>
      )}

      {formTarget && <CarFormDialog car={formTarget.car} onClose={() => setFormTarget(null)} />}
      <ConfirmDeleteDialog
        open={deleteTarget !== null}
        title="Delete car"
        message={`Delete ${deleteTarget?.manufacturer.name ?? ''} ${deleteTarget?.name ?? ''}?`}
        pending={remove.isPending}
        error={deleteError}
        onConfirm={confirmDelete}
        onClose={closeDelete}
      />
      <BlockedDeleteDialog open={blocking !== null} blocking={blocking ?? []} onClose={() => setBlocking(null)} />
    </Stack>
  )
}
