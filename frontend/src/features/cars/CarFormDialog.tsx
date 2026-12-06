import Alert from '@mui/material/Alert'
import Button from '@mui/material/Button'
import Dialog from '@mui/material/Dialog'
import DialogActions from '@mui/material/DialogActions'
import DialogContent from '@mui/material/DialogContent'
import DialogTitle from '@mui/material/DialogTitle'
import MenuItem from '@mui/material/MenuItem'
import TextField from '@mui/material/TextField'
import { Controller, useForm } from 'react-hook-form'
import { useCreateCar, useUpdateCar } from '../../api/cars'
import { useEnums } from '../../api/enums'
import { useManufacturerOptions } from '../../api/manufacturers'
import { useNotify } from '../../hooks/useNotify'
import { applyServerErrors } from '../../lib/applyServerErrors'
import type { Car } from '../../types/api'

interface FormValues {
  manufacturer_id: number | ''
  name: string
  size: string
  color: string
  engine_type: string
}

const FIELDS = ['manufacturer_id', 'name', 'size', 'color', 'engine_type'] as const

interface CarFormDialogProps {
  /** `null` = create. */
  car: Car | null
  onClose: () => void
}

/** Mount it only while open, so the form state resets each time. */
export function CarFormDialog({ car, onClose }: CarFormDialogProps) {
  const notify = useNotify()
  const create = useCreateCar()
  const update = useUpdateCar()
  const enums = useEnums()
  const manufacturers = useManufacturerOptions()
  const {
    register,
    control,
    handleSubmit,
    setError,
    clearErrors,
    formState: { errors, isSubmitting },
  } = useForm<FormValues>({
    defaultValues: {
      manufacturer_id: car?.manufacturer.id ?? '',
      name: car?.name ?? '',
      size: car?.size ?? '',
      color: car?.color ?? '',
      engine_type: car?.engine_type ?? '',
    },
  })

  const loadError = enums.error ?? manufacturers.error
  const ready = Boolean(enums.data && manufacturers.data)

  const onSubmit = handleSubmit(async (values) => {
    clearErrors('root.server')
    const input = {
      name: values.name.trim(),
      size: values.size,
      color: values.color,
      engine_type: values.engine_type,
    }
    try {
      if (car) {
        await update.mutateAsync({ id: car.id, input })
        notify.success('Car updated')
      } else {
        await create.mutateAsync({ ...input, manufacturer_id: Number(values.manufacturer_id) })
        notify.success('Car created')
      }
      onClose()
    } catch (error) {
      applyServerErrors(error, setError, FIELDS)
    }
  })

  const required = (label: string) => ({ required: `${label} is required` })

  return (
    <Dialog open onClose={isSubmitting ? undefined : onClose} maxWidth="xs" fullWidth>
      <form onSubmit={onSubmit} noValidate>
        <DialogTitle>{car ? 'Edit car' : 'Add car'}</DialogTitle>
        <DialogContent>
          {errors.root?.server && (
            <Alert severity="error" sx={{ mb: 2 }}>
              {errors.root.server.message}
            </Alert>
          )}
          {loadError && (
            <Alert severity="error" sx={{ mb: 2 }}>
              Could not load form options: {loadError.message}
            </Alert>
          )}
          <Controller
            name="manufacturer_id"
            control={control}
            rules={required('Manufacturer')}
            render={({ field, fieldState }) => (
              <TextField
                {...field}
                select
                fullWidth
                margin="dense"
                label="Manufacturer"
                disabled={car !== null}
                error={Boolean(fieldState.error)}
                helperText={fieldState.error?.message ?? (car ? 'The manufacturer cannot be changed.' : undefined)}
              >
                {car && !manufacturers.data && (
                  <MenuItem value={car.manufacturer.id}>{car.manufacturer.name}</MenuItem>
                )}
                {manufacturers.data?.map((m) => (
                  <MenuItem key={m.id} value={m.id}>
                    {m.name}
                  </MenuItem>
                ))}
              </TextField>
            )}
          />
          <TextField
            fullWidth
            margin="dense"
            label="Name"
            error={Boolean(errors.name)}
            helperText={errors.name?.message}
            {...register('name', {
              required: 'Name is required',
              validate: (value) => value.trim() !== '' || 'Name is required',
              maxLength: { value: 255, message: 'Name must be at most 255 characters' },
            })}
          />
          {(
            [
              ['size', 'Size', enums.data?.sizes],
              ['color', 'Colour', enums.data?.colors],
              ['engine_type', 'Engine type', enums.data?.engine_types],
            ] as const
          ).map(([name, label, options]) => (
            <Controller
              key={name}
              name={name}
              control={control}
              rules={required(label)}
              render={({ field, fieldState }) => (
                <TextField
                  {...field}
                  select
                  fullWidth
                  margin="dense"
                  label={label}
                  error={Boolean(fieldState.error)}
                  helperText={fieldState.error?.message}
                >
                  {!options && car && <MenuItem value={field.value}>{field.value}</MenuItem>}
                  {options?.map((o) => (
                    <MenuItem key={o.value} value={o.value}>
                      {o.label}
                    </MenuItem>
                  ))}
                </TextField>
              )}
            />
          ))}
        </DialogContent>
        <DialogActions>
          <Button onClick={onClose} disabled={isSubmitting}>
            Cancel
          </Button>
          <Button type="submit" variant="contained" disabled={isSubmitting || !ready}>
            {car ? 'Save' : 'Create'}
          </Button>
        </DialogActions>
      </form>
    </Dialog>
  )
}
