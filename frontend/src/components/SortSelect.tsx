import FormControl from '@mui/material/FormControl'
import InputLabel from '@mui/material/InputLabel'
import MenuItem from '@mui/material/MenuItem'
import Select from '@mui/material/Select'
import { useId } from 'react'

export interface SortOption {
  /** e.g. `name` or `-name` */
  value: string
  label: string
}

interface SortSelectProps {
  value: string
  options: readonly SortOption[]
  onChange: (value: string) => void
}

export function SortSelect({ value, options, onChange }: SortSelectProps) {
  const id = useId()
  return (
    <FormControl size="small" sx={{ minWidth: 180 }}>
      <InputLabel id={`${id}-label`}>Sort by</InputLabel>
      <Select
        labelId={`${id}-label`}
        label="Sort by"
        value={options.some((o) => o.value === value) ? value : ''}
        onChange={(event) => onChange(event.target.value)}
      >
        {options.map((option) => (
          <MenuItem key={option.value} value={option.value}>
            {option.label}
          </MenuItem>
        ))}
      </Select>
    </FormControl>
  )
}
