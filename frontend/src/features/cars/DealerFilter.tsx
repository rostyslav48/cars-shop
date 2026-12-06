import Autocomplete from '@mui/material/Autocomplete'
import TextField from '@mui/material/TextField'
import { useState } from 'react'
import { useDealerOptions } from '../../api/dealers'
import { ApiError } from '../../api/client'
import { useDebouncedValue } from '../../hooks/useDebouncedValue'
import type { IdName } from '../../types/api'

interface DealerFilterProps {
  /** Selected dealer id from the URL, `''` when unset. */
  value: string
  /** Name of the selected dealer when known. */
  selectedName: string | undefined
  onChange: (id: string, dealer: IdName | null) => void
}

/** Renders nothing while `/dealers/options` does not exist (404). */
export function DealerFilter({ value, selectedName, onChange }: DealerFilterProps) {
  const [input, setInput] = useState('')
  const search = useDebouncedValue(input.trim(), 300)
  const options = useDealerOptions(search)

  if (options.error instanceof ApiError && options.error.status === 404) return null

  const selected: IdName | null = value === '' ? null : { id: Number(value), name: selectedName ?? `Dealer #${value}` }

  return (
    <Autocomplete
      size="small"
      sx={{ minWidth: 200 }}
      options={options.data ?? []}
      value={selected}
      loading={options.isFetching}
      filterOptions={(all) => all}
      getOptionLabel={(option) => option.name}
      isOptionEqualToValue={(a, b) => a.id === b.id}
      onChange={(_, dealer) => onChange(dealer ? String(dealer.id) : '', dealer)}
      onInputChange={(_, text, reason) => {
        if (reason === 'input') setInput(text)
        else if (reason === 'clear' || reason === 'reset') setInput('')
      }}
      renderInput={(params) => <TextField {...params} label="Dealer" />}
    />
  )
}
