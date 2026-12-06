import Alert from '@mui/material/Alert'
import Button from '@mui/material/Button'
import Dialog from '@mui/material/Dialog'
import DialogActions from '@mui/material/DialogActions'
import DialogContent from '@mui/material/DialogContent'
import DialogTitle from '@mui/material/DialogTitle'
import TextField from '@mui/material/TextField'
import { useForm } from 'react-hook-form'
import { useCreateManufacturer, useUpdateManufacturer } from '../../api/manufacturers'
import { useNotify } from '../../hooks/useNotify'
import { applyServerErrors } from '../../lib/applyServerErrors'
import type { Manufacturer } from '../../types/api'

interface FormValues {
  name: string
}

interface ManufacturerFormDialogProps {
  /** `null` = create. */
  manufacturer: Manufacturer | null
  onClose: () => void
}

/** Mount it only while open, so the form state resets each time. */
export function ManufacturerFormDialog({ manufacturer, onClose }: ManufacturerFormDialogProps) {
  const notify = useNotify()
  const create = useCreateManufacturer()
  const update = useUpdateManufacturer()
  const {
    register,
    handleSubmit,
    setError,
    clearErrors,
    formState: { errors, isSubmitting },
  } = useForm<FormValues>({ defaultValues: { name: manufacturer?.name ?? '' } })

  const onSubmit = handleSubmit(async (values) => {
    clearErrors('root.server')
    try {
      if (manufacturer) {
        await update.mutateAsync({ id: manufacturer.id, input: values })
        notify.success('Manufacturer updated')
      } else {
        await create.mutateAsync(values)
        notify.success('Manufacturer created')
      }
      onClose()
    } catch (error) {
      applyServerErrors(error, setError, ['name'])
    }
  })

  return (
    <Dialog open onClose={isSubmitting ? undefined : onClose} maxWidth="xs" fullWidth>
      <form onSubmit={onSubmit} noValidate>
        <DialogTitle>{manufacturer ? 'Edit manufacturer' : 'Add manufacturer'}</DialogTitle>
        <DialogContent>
          {errors.root?.server && (
            <Alert severity="error" sx={{ mb: 2 }}>
              {errors.root.server.message}
            </Alert>
          )}
          <TextField
            autoFocus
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
        </DialogContent>
        <DialogActions>
          <Button onClick={onClose} disabled={isSubmitting}>
            Cancel
          </Button>
          <Button type="submit" variant="contained" disabled={isSubmitting}>
            {manufacturer ? 'Save' : 'Create'}
          </Button>
        </DialogActions>
      </form>
    </Dialog>
  )
}
