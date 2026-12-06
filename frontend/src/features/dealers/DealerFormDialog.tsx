import Alert from '@mui/material/Alert'
import Button from '@mui/material/Button'
import Dialog from '@mui/material/Dialog'
import DialogActions from '@mui/material/DialogActions'
import DialogContent from '@mui/material/DialogContent'
import DialogTitle from '@mui/material/DialogTitle'
import TextField from '@mui/material/TextField'
import { useForm } from 'react-hook-form'
import { useCreateDealer, useUpdateDealer } from '../../api/dealers'
import { useNotify } from '../../hooks/useNotify'
import { applyServerErrors } from '../../lib/applyServerErrors'
import type { Dealer } from '../../types/api'

interface FormValues {
  name: string
  city: string
  country: string
  employees_count: string
}

const FIELDS = ['name', 'city', 'country', 'employees_count'] as const

interface DealerFormDialogProps {
  /** `null` = create. */
  dealer: Dealer | null
  onClose: () => void
}

/** Mount it only while open, so the form state resets each time. */
export function DealerFormDialog({ dealer, onClose }: DealerFormDialogProps) {
  const notify = useNotify()
  const create = useCreateDealer()
  const update = useUpdateDealer()
  const {
    register,
    handleSubmit,
    setError,
    clearErrors,
    formState: { errors, isSubmitting },
  } = useForm<FormValues>({
    defaultValues: {
      name: dealer?.name ?? '',
      city: dealer?.city ?? '',
      country: dealer?.country ?? '',
      employees_count: dealer ? String(dealer.employees_count) : '',
    },
  })

  const onSubmit = handleSubmit(async (values) => {
    clearErrors('root.server')
    const input = {
      name: values.name.trim(),
      city: values.city.trim(),
      country: values.country.trim(),
      employees_count: Number(values.employees_count),
    }
    try {
      if (dealer) {
        await update.mutateAsync({ id: dealer.id, input })
        notify.success('Dealer updated')
      } else {
        await create.mutateAsync(input)
        notify.success('Dealer created')
      }
      onClose()
    } catch (error) {
      applyServerErrors(error, setError, FIELDS)
    }
  })

  const text = (label: string) => ({
    required: `${label} is required`,
    validate: (value: string) => value.trim() !== '' || `${label} is required`,
    maxLength: { value: 255, message: `${label} must be at most 255 characters` },
  })

  return (
    <Dialog open onClose={isSubmitting ? undefined : onClose} maxWidth="xs" fullWidth>
      <form onSubmit={onSubmit} noValidate>
        <DialogTitle>{dealer ? 'Edit dealer' : 'Add dealer'}</DialogTitle>
        <DialogContent>
          {errors.root?.server && (
            <Alert severity="error" sx={{ mb: 2 }}>
              {errors.root.server.message}
            </Alert>
          )}
          <TextField
            fullWidth
            margin="dense"
            label="Name"
            error={Boolean(errors.name)}
            helperText={errors.name?.message}
            {...register('name', text('Name'))}
          />
          <TextField
            fullWidth
            margin="dense"
            label="Country"
            error={Boolean(errors.country)}
            helperText={errors.country?.message}
            {...register('country', text('Country'))}
          />
          <TextField
            fullWidth
            margin="dense"
            label="City"
            error={Boolean(errors.city)}
            helperText={errors.city?.message}
            {...register('city', text('City'))}
          />
          <TextField
            fullWidth
            margin="dense"
            label="Employees"
            error={Boolean(errors.employees_count)}
            helperText={errors.employees_count?.message}
            slotProps={{ htmlInput: { inputMode: 'numeric' } }}
            {...register('employees_count', {
              required: 'Employees is required',
              validate: (value) => /^\d+$/.test(value.trim()) || 'Enter a whole number, 0 or more',
              max: { value: 2147483647, message: 'Too large' },
            })}
          />
        </DialogContent>
        <DialogActions>
          <Button onClick={onClose} disabled={isSubmitting}>
            Cancel
          </Button>
          <Button type="submit" variant="contained" disabled={isSubmitting}>
            {dealer ? 'Save' : 'Create'}
          </Button>
        </DialogActions>
      </form>
    </Dialog>
  )
}
