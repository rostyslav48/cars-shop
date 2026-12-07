import AddIcon from '@mui/icons-material/Add'
import DeleteIcon from '@mui/icons-material/Delete'
import EditIcon from '@mui/icons-material/Edit'
import FilterListIcon from '@mui/icons-material/FilterList'
import Box from '@mui/material/Box'
import Button from '@mui/material/Button'
import Checkbox from '@mui/material/Checkbox'
import Chip from '@mui/material/Chip'
import Collapse from '@mui/material/Collapse'
import FormControlLabel from '@mui/material/FormControlLabel'
import IconButton from '@mui/material/IconButton'
import Link from '@mui/material/Link'
import Stack from '@mui/material/Stack'
import Tooltip from '@mui/material/Tooltip'
import Typography from '@mui/material/Typography'
import useMediaQuery from '@mui/material/useMediaQuery'
import { useTheme } from '@mui/material/styles'
import { useCallback, useEffect, useState } from 'react'
import { Link as RouterLink } from 'react-router'
import { useCarById } from '../api/cars'
import { useDealers, useDeleteDealer, useLocations } from '../api/dealers'
import { useEnums } from '../api/enums'
import { useManufacturerOptions } from '../api/manufacturers'
import { ConfirmDeleteDialog } from '../components/ConfirmDeleteDialog'
import { DataTable, type Column } from '../components/DataTable'
import { FilterSelect } from '../components/FilterSelect'
import { SearchField } from '../components/SearchField'
import { SortSelect, type SortOption } from '../components/SortSelect'
import { CountRangeFilter } from '../features/dealers/CountRangeFilter'
import { DealerFormDialog } from '../features/dealers/DealerFormDialog'
import { PriceRangeFilter } from '../features/cars/PriceRangeFilter'
import { useListParams } from '../hooks/useListParams'
import { useNotify } from '../hooks/useNotify'
import { CARS_HINT } from '../lib/carsHint'
import { formatCents } from '../lib/formatCents'
import { labelOf } from '../lib/labelOf'
import type { Dealer } from '../types/api'
import { useDocumentTitle } from '../hooks/useDocumentTitle'

const FILTER_KEYS = [
  'search',
  'country',
  'city',
  'manufacturer_id',
  'cars_min',
  'cars_max',
  'car_id',
  'car_size',
  'car_color',
  'car_engine_type',
  'in_stock',
  'price_min_cents',
  'price_max_cents',
] as const

type FilterKey = (typeof FILTER_KEYS)[number]

const SORT_OPTIONS: readonly SortOption[] = [
  { value: 'name', label: 'Name (A–Z)' },
  { value: '-name', label: 'Name (Z–A)' },
  { value: 'price', label: 'Price: lowest first (dealer\'s lowest price)' },
  { value: '-price', label: 'Price: highest first (dealer\'s lowest price)' },
  { value: 'city', label: 'City (A–Z)' },
  { value: '-city', label: 'City (Z–A)' },
  { value: 'country', label: 'Country (A–Z)' },
  { value: '-country', label: 'Country (Z–A)' },
  { value: '-cars_count', label: 'Most cars' },
  { value: 'cars_count', label: 'Fewest cars' },
  { value: '-employees_count', label: 'Most employees' },
  { value: 'employees_count', label: 'Fewest employees' },
  { value: '-stock_count', label: 'Stock: most first' },
  { value: 'stock_count', label: 'Stock: fewest first' },
]
const ALLOWED_SORTS = SORT_OPTIONS.map((option) => option.value)

const centsLabel = (cents: string) => formatCents(Number(cents))

type FormTarget = { dealer: Dealer | null } | null

export function DealersPage() {
  useDocumentTitle('Dealers')
  const notify = useNotify()
  const theme = useTheme()
  const isDesktop = useMediaQuery(theme.breakpoints.up('md'))
  const isNarrow = useMediaQuery(theme.breakpoints.down('sm'))
  const [filtersOpen, setFiltersOpen] = useState(false)

  const list = useListParams({ filterKeys: FILTER_KEYS, defaultSort: 'name', allowedSorts: ALLOWED_SORTS })
  const { filters, sort, page, apiParams, setFilters, setSort, setPage, setPerPage } = list

  const query = useDealers(apiParams)
  const remove = useDeleteDealer()
  const enums = useEnums()
  const manufacturers = useManufacturerOptions()
  const allLocations = useLocations('')
  const cityLocations = useLocations(filters.country)

  const carId = /^\d+$/.test(filters.car_id) ? Number(filters.car_id) : null
  const car = useCarById(carId)

  const handleSearch = useCallback((search: string) => setFilters({ search }, { replace: true }), [setFilters])
  const handlePrice = useCallback(
    (range: { price_min_cents: string; price_max_cents: string }) => setFilters(range, { replace: true }),
    [setFilters],
  )
  const handleCars = useCallback(
    (range: { cars_min: string; cars_max: string }) => setFilters(range, { replace: true }),
    [setFilters],
  )

  // A city that does not exist in the selected country is dropped (also after back/forward or a typed URL).
  const cities = cityLocations.data?.cities
  useEffect(() => {
    if (cities && !cityLocations.isPlaceholderData && filters.city && !cities.includes(filters.city)) {
      setFilters({ city: '' }, { replace: true })
    }
  }, [cities, cityLocations.isPlaceholderData, filters.city, setFilters])

  const [formTarget, setFormTarget] = useState<FormTarget>(null)
  const [deleteTarget, setDeleteTarget] = useState<Dealer | null>(null)
  const [deleteError, setDeleteError] = useState<string | null>(null)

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
      onError: (error) => setDeleteError(error.message),
    })
  }

  const chips: { key: string; label: string; clear: Partial<Record<FilterKey, string>> }[] = []
  if (filters.search) chips.push({ key: 'search', label: `Search: ${filters.search}`, clear: { search: '' } })
  if (filters.country) chips.push({ key: 'country', label: `Country: ${filters.country}`, clear: { country: '', city: '' } })
  if (filters.city) chips.push({ key: 'city', label: `City: ${filters.city}`, clear: { city: '' } })
  if (filters.manufacturer_id) {
    const name = manufacturers.data?.find((m) => String(m.id) === filters.manufacturer_id)?.name
    chips.push({
      key: 'manufacturer_id',
      label: `Manufacturer: ${name ?? `#${filters.manufacturer_id}`}`,
      clear: { manufacturer_id: '' },
    })
  }
  if (filters.cars_min) chips.push({ key: 'cars_min', label: `Min cars: ${filters.cars_min}`, clear: { cars_min: '' } })
  if (filters.cars_max) chips.push({ key: 'cars_max', label: `Max cars: ${filters.cars_max}`, clear: { cars_max: '' } })
  if (filters.car_id) {
    const found = car.data
    chips.push({
      key: 'car_id',
      label: `Car: ${
        found
          ? `${found.manufacturer.name} ${found.name} · ${labelOf(enums.data?.colors, found.color)} · ${labelOf(enums.data?.engine_types, found.engine_type)}`
          : `#${filters.car_id}`
      }`,
      clear: { car_id: '' },
    })
  }
  if (filters.car_size) chips.push({ key: 'car_size', label: `Car size: ${labelOf(enums.data?.sizes, filters.car_size)}`, clear: { car_size: '' } })
  if (filters.car_color) chips.push({ key: 'car_color', label: `Car colour: ${labelOf(enums.data?.colors, filters.car_color)}`, clear: { car_color: '' } })
  if (filters.car_engine_type) {
    chips.push({
      key: 'car_engine_type',
      label: `Car engine: ${labelOf(enums.data?.engine_types, filters.car_engine_type)}`,
      clear: { car_engine_type: '' },
    })
  }
  if (filters.in_stock) chips.push({ key: 'in_stock', label: 'In stock', clear: { in_stock: '' } })
  if (filters.price_min_cents) {
    chips.push({ key: 'price_min_cents', label: `Min ${centsLabel(filters.price_min_cents)}`, clear: { price_min_cents: '' } })
  }
  if (filters.price_max_cents) {
    chips.push({ key: 'price_max_cents', label: `Max ${centsLabel(filters.price_max_cents)}`, clear: { price_max_cents: '' } })
  }

  const clearAll = () => setFilters(Object.fromEntries(FILTER_KEYS.map((key) => [key, ''])) as Record<FilterKey, string>)

  const hasFilters = chips.length > 0

  const nameCell = (row: Dealer) => (
    <Link component={RouterLink} to={`/dealers/${row.id}`} underline="hover" sx={{ fontWeight: 600 }}>
      {row.name}
    </Link>
  )
  const isSoldOut = (row: Dealer) => carId !== null && row.stock_count === 0
  const soldOutChip = <Chip label="Sold out" size="small" variant="outlined" data-testid="sold-out-chip" />
  const stockCell = (row: Dealer) =>
    isSoldOut(row) ? soldOutChip : <span data-testid="dealer-stock">{row.stock_count ?? 0}</span>
  const priceText = (row: Dealer) =>
    row.min_price_cents == null ? '—' : `${carId === null ? 'from ' : ''}${formatCents(row.min_price_cents)}`

  // On narrow screens the details stack under the name instead of scrolling sideways.
  const infoColumns: Column<Dealer>[] = isNarrow
    ? [
        {
          key: 'name',
          header: 'Dealer',
          render: (row) => (
            <Stack>
              {nameCell(row)}
              <Typography variant="body2" color="text.secondary">
                {row.city}, {row.country}
              </Typography>
              <Typography variant="body2" color="text.secondary">
                {row.employees_count} employees ·{' '}
                <Tooltip title={CARS_HINT} describeChild>
                  <span tabIndex={0} style={{ cursor: 'help' }}>
                    {row.cars_count ?? 0} cars
                  </span>
                </Tooltip>{' '}
                · {priceText(row)}
              </Typography>
              {carId !== null && (
                <Box sx={{ mt: 0.5 }}>
                  {isSoldOut(row) ? (
                    soldOutChip
                  ) : (
                    <Typography variant="body2" color="text.secondary">
                      In stock: <span data-testid="dealer-stock">{row.stock_count ?? 0}</span>
                    </Typography>
                  )}
                </Box>
              )}
            </Stack>
          ),
        },
      ]
    : [
        { key: 'name', header: 'Dealer', render: nameCell },
        { key: 'location', header: 'Location', render: (row) => `${row.city}, ${row.country}` },
        { key: 'employees', header: 'Employees', align: 'right', render: (row) => row.employees_count },
        {
          key: 'cars',
          header: (
            <Tooltip title={CARS_HINT} describeChild>
              <span tabIndex={0} style={{ cursor: 'help', borderBottom: '1px dotted' }}>
                Cars
              </span>
            </Tooltip>
          ),
          align: 'right',
          render: (row) => row.cars_count ?? 0,
        },
        { key: 'price', header: carId === null ? 'Lowest price' : 'Price', align: 'right', render: priceText },
        ...(carId === null
          ? []
          : [{ key: 'stock', header: 'In stock', align: 'right', render: stockCell } satisfies Column<Dealer>]),
      ]

  const columns: Column<Dealer>[] = [
    ...infoColumns,
    {
      key: 'actions',
      header: 'Actions',
      align: 'right',
      width: isNarrow ? 96 : 190,
      render: (row) => (
        <Box sx={{ whiteSpace: 'nowrap' }}>
          {!isNarrow && (
            <Button size="small" component={RouterLink} to={`/dealers/${row.id}`} aria-label={`Open ${row.name}`}>
              Open
            </Button>
          )}
          <IconButton aria-label={`Edit ${row.name}`} onClick={() => setFormTarget({ dealer: row })}>
            <EditIcon fontSize="small" />
          </IconButton>
          <IconButton aria-label={`Delete ${row.name}`} onClick={() => setDeleteTarget(row)}>
            <DeleteIcon fontSize="small" />
          </IconButton>
        </Box>
      ),
    },
  ]

  return (
    <Stack spacing={2}>
      <Stack direction="row" sx={{ justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 1 }}>
        <Typography variant="h4" component="h1">
          Dealers
        </Typography>
        <Button variant="contained" startIcon={<AddIcon />} onClick={() => setFormTarget({ dealer: null })}>
          Add dealer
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
            aria-controls="dealer-filters"
          >
            {filtersOpen ? 'Hide filters' : 'Filters'}
            {hasFilters ? ` (${chips.length})` : ''}
          </Button>
        )}
      </Stack>

      <Collapse in={isDesktop || filtersOpen} unmountOnExit={false}>
        <Box id="dealer-filters" component="section" aria-label="Filters">
          <Stack direction="row" useFlexGap sx={{ flexWrap: 'wrap', gap: 2, alignItems: 'flex-start' }}>
            <FilterSelect
              label="Country"
              value={filters.country}
              options={(allLocations.data?.countries ?? []).map((c) => ({ value: c, label: c }))}
              onChange={(country) => setFilters({ country, city: '' })}
            />
            <FilterSelect
              label="City"
              value={filters.city}
              options={(cities ?? []).map((c) => ({ value: c, label: c }))}
              onChange={(city) => setFilters({ city })}
            />
            <FilterSelect
              label="Manufacturer"
              value={filters.manufacturer_id}
              options={(manufacturers.data ?? []).map((m) => ({ value: m.id, label: m.name }))}
              onChange={(value) => setFilters({ manufacturer_id: value })}
            />
            <CountRangeFilter min={filters.cars_min} max={filters.cars_max} onChange={handleCars} />
            <FilterSelect
              label="Car size"
              value={filters.car_size}
              options={enums.data?.sizes ?? []}
              onChange={(value) => setFilters({ car_size: value })}
            />
            <FilterSelect
              label="Car colour"
              value={filters.car_color}
              options={enums.data?.colors ?? []}
              onChange={(value) => setFilters({ car_color: value })}
            />
            <FilterSelect
              label="Car engine"
              value={filters.car_engine_type}
              options={enums.data?.engine_types ?? []}
              onChange={(value) => setFilters({ car_engine_type: value })}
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

      <DataTable
        columns={columns}
        rows={query.data?.data}
        getRowId={(row) => row.id}
        meta={query.data?.meta}
        isLoading={query.isPending}
        isFetching={query.isFetching}
        error={query.error}
        onRetry={() => void query.refetch()}
        onClearFilters={clearAll}
        onPageChange={setPage}
        onPerPageChange={setPerPage}
        emptyMessage={hasFilters ? 'No dealers match your filters.' : 'No dealers yet.'}
        isRowMuted={isSoldOut}
      />

      {formTarget && <DealerFormDialog dealer={formTarget.dealer} onClose={() => setFormTarget(null)} />}
      <ConfirmDeleteDialog
        open={deleteTarget !== null}
        title="Delete dealer"
        message={`Delete ${deleteTarget?.name ?? ''}? Its manufacturer contracts and all of its stock are deleted with it. This cannot be undone.`}
        pending={remove.isPending}
        error={deleteError}
        onConfirm={confirmDelete}
        onClose={closeDelete}
      />
    </Stack>
  )
}
