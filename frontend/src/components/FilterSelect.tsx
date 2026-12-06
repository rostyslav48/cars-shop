import FormControl from '@mui/material/FormControl'
import InputLabel from '@mui/material/InputLabel'
import MenuItem from '@mui/material/MenuItem'
import Select from '@mui/material/Select'
import { useId } from 'react'

interface FilterSelectProps {
  label: string
  value: string
  options: readonly { value: string | number; label: string }[]
  onChange: (value: string) => void
  disabled?: boolean
}

export function FilterSelect({ label, value, options, onChange, disabled }: FilterSelectProps) {
  const id = useId()
  const known = options.some((o) => String(o.value) === value)
  return (
    <FormControl size="small" sx={{ minWidth: 150 }} disabled={disabled}>
      <InputLabel id={`${id}-label`}>{label}</InputLabel>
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
