import { useQuery } from '@tanstack/react-query'
import Alert from '@mui/material/Alert'
import Autocomplete from '@mui/material/Autocomplete'
import Button from '@mui/material/Button'
import Dialog from '@mui/material/Dialog'
import DialogActions from '@mui/material/DialogActions'
import DialogContent from '@mui/material/DialogContent'
import DialogTitle from '@mui/material/DialogTitle'
import InputAdornment from '@mui/material/InputAdornment'
import MenuItem from '@mui/material/MenuItem'
import TextField from '@mui/material/TextField'
import { useState } from 'react'
import { Controller, useForm, useWatch } from 'react-hook-form'
import { carKeys, carsApi } from '../../api/cars'
import { ApiError } from '../../api/client'
import { useEnums } from '../../api/enums'
import { useCreateStock, useStockedCarIds, useUpdateStock, type StockPatchInput } from '../../api/stock'
import { useDebouncedValue } from '../../hooks/useDebouncedValue'
import { useNotify } from '../../hooks/useNotify'
import { applyServerErrors } from '../../lib/applyServerErrors'
import { labelOf } from '../../lib/labelOf'
import { centsToDollars, dollarsToCents, MAX_UNSIGNED_INT } from '../../lib/money'
import type { Car, Dealer, Stock } from '../../types/api'
import { StockCarSummary } from './StockCarSummary'

interface FormValues {
  manufacturer_id: number | ''
  car: Car | null
  count: string
  price: string
}

const FIELDS = ['manufacturer_id', 'car', 'count', 'price'] as const

interface StockFormDialogProps {
  dealer: Dealer
  /** `null` = add stock; a row = edit its count and price. */
  row: Stock | null
  onClose: () => void
}

/** Server field names differ from the form's (`car_id`, `price_cents`); remap before applying. */
function remapErrors(error: unknown): unknown {
  if (!(error instanceof ApiError) || error.status !== 422 || !error.errors) return error
  const { car_id: car, price_cents: price, ...rest } = error.errors
  return new ApiError(error.status, error.message, {
    errors: { ...rest, ...(car && { car }), ...(price && { price }) },
  })
}

/** Mount it only while open, so the form state resets each time. */
export function StockFormDialog({ dealer, row, onClose }: StockFormDialogProps) {
  const notify = useNotify()
  const enums = useEnums()
  const create = useCreateStock(dealer.id)
  const update = useUpdateStock()
  const linked = dealer.manufacturers ?? []
  const {
    register,
    control,
    handleSubmit,
    setError,
    clearErrors,
    setValue,
    formState: { errors, isSubmitting },
  } = useForm<FormValues>({
    defaultValues: {
      manufacturer_id: linked.length === 1 ? linked[0].id : '',
      car: null,
      count: row ? String(row.count) : '1',
      price: row ? centsToDollars(row.price_cents) : '',
    },
  })

  // Only the dealer's linked brands are offered; the car list is then fetched for the chosen brand,
  // so it is never truncated by cars of brands the dealer cannot sell.
  const manufacturerId = useWatch({ control, name: 'manufacturer_id' })
  const [inputValue, setInputValue] = useState('')
  const [search, setSearch] = useState('')
  const debouncedSearch = useDebouncedValue(search.trim(), 250)
  const carParams = { manufacturer_id: manufacturerId, search: debouncedSearch, sort: 'name', per_page: 20 }
  const cars = useQuery({
    queryKey: carKeys.list(carParams),
    queryFn: ({ signal }) => carsApi.list(carParams, signal),
    enabled: !row && manufacturerId !== '',
  })

  const stocked = useStockedCarIds(dealer.id, !row)
  const isStocked = (car: Car) => stocked.data?.has(car.id) ?? false

  const carLabel = (car: Car) =>
    `${car.name} · ${labelOf(enums.data?.sizes, car.size)} · ${labelOf(enums.data?.colors, car.color)} · ${labelOf(enums.data?.engine_types, car.engine_type)}`

  const onSubmit = handleSubmit(async (values) => {
    clearErrors('root.server')
    const count = Number(values.count)
    const priceCents = dollarsToCents(values.price) as number
    try {
      if (row) {
        const input: StockPatchInput = {}
        if (count !== row.count) input.count = count
        if (priceCents !== row.price_cents) input.price_cents = priceCents
        if (Object.keys(input).length > 0) {
          await update.mutateAsync({ id: row.id, input })
          notify.success('Stock updated')
        }
      } else {
        await create.mutateAsync({ car_id: (values.car as Car).id, count, price_cents: priceCents })
        notify.success(`Added ${(values.car as Car).name} to stock`)
      }
      onClose()
    } catch (error) {
      applyServerErrors(remapErrors(error), setError, FIELDS)
    }
  })

  return (
    <Dialog open onClose={isSubmitting ? undefined : onClose} maxWidth="xs" fullWidth>
      <form onSubmit={onSubmit} noValidate>
        <DialogTitle>{row ? 'Edit stock' : 'Add stock'}</DialogTitle>
        <DialogContent>
          {errors.root?.server && (
            <Alert severity="error" sx={{ mb: 2 }}>
              {errors.root.server.message}
            </Alert>
          )}
          {row ? (
            <div style={{ marginBottom: 8 }}>
              <StockCarSummary car={row.car} count={row.count} priceCents={row.price_cents} />
            </div>
          ) : (
            <>
              <Controller
                name="manufacturer_id"
                control={control}
                rules={{ required: 'Manufacturer is required' }}
                render={({ field, fieldState }) => (
                  <TextField
                    {...field}
                    select
                    fullWidth
                    margin="dense"
                    label="Manufacturer"
                    error={Boolean(fieldState.error)}
                    helperText={fieldState.error?.message ?? 'Only manufacturers linked to this dealer.'}
                    onChange={(event) => {
                      field.onChange(event)
                      setValue('car', null)
                      setInputValue('')
                      setSearch('')
                    }}
                  >
                    {linked.map((m) => (
                      <MenuItem key={m.id} value={m.id}>
                        {m.name}
                      </MenuItem>
                    ))}
                  </TextField>
                )}
              />
              <Controller
                name="car"
                control={control}
                rules={{ required: 'Choose a car' }}
                render={({ field, fieldState }) => (
                  <Autocomplete
                    options={cars.data?.data ?? []}
                    value={field.value}
                    onChange={(_, value) => field.onChange(value)}
                    inputValue={inputValue}
                    onInputChange={(_, value, reason) => {
                      setInputValue(value)
                      if (reason === 'input' || reason === 'clear') setSearch(value)
                    }}
                    disabled={manufacturerId === ''}
                    loading={cars.isFetching}
                    filterOptions={(options) => options}
                    getOptionLabel={carLabel}
                    getOptionDisabled={isStocked}
                    renderOption={({ key, ...props }, car) => (
                      <li key={key} {...props}>
                        {carLabel(car)}
                        {isStocked(car) && <em style={{ marginLeft: 8 }}>(already in stock)</em>}
                      </li>
                    )}
                    isOptionEqualToValue={(a, b) => a.id === b.id}
                    noOptionsText="No cars of this manufacturer match"
                    renderInput={(params) => (
                      <TextField
                        {...params}
                        inputRef={field.ref}
                        onBlur={field.onBlur}
                        margin="dense"
                        label="Car"
                        error={Boolean(fieldState.error)}
                        helperText={fieldState.error?.message}
                      />
                    )}
                  />
                )}
              />
            </>
          )}
          <TextField
            fullWidth
            margin="dense"
            label="Count"
            error={Boolean(errors.count)}
            helperText={errors.count?.message ?? '0 means sold out.'}
            slotProps={{ htmlInput: { inputMode: 'numeric' } }}
            {...register('count', {
              required: 'Count is required',
              validate: (value) =>
                (/^\d+$/.test(value.trim()) && Number(value) <= MAX_UNSIGNED_INT) || 'Enter a whole number, 0 or more',
            })}
          />
          <TextField
            fullWidth
            margin="dense"
            label="Price"
            error={Boolean(errors.price)}
            helperText={errors.price?.message}
            slotProps={{
              htmlInput: { inputMode: 'decimal' },
              input: { startAdornment: <InputAdornment position="start">$</InputAdornment> },
            }}
            {...register('price', {
              required: 'Price is required',
              validate: (value) => dollarsToCents(value) !== null || 'Enter a price in dollars, e.g. 25999.50',
            })}
          />
        </DialogContent>
        <DialogActions>
          <Button onClick={onClose} disabled={isSubmitting}>
            Cancel
          </Button>
          <Button type="submit" variant="contained" disabled={isSubmitting}>
            {row ? 'Save' : 'Add'}
          </Button>
        </DialogActions>
      </form>
    </Dialog>
  )
}
