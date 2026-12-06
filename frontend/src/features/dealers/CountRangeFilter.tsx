import Stack from '@mui/material/Stack'
import TextField from '@mui/material/TextField'
import { useEffect, useRef, useState } from 'react'

interface CountRangeFilterProps {
  /** Committed values (from the URL), `''` when unset. */
  min: string
  max: string
  onChange: (range: { cars_min: string; cars_max: string }) => void
  delayMs?: number
}

const INT = /^\d{1,9}$/

/** Parses a non-negative integer; `''` for empty, `null` when invalid. */
function parse(text: string): string | null {
  const value = text.trim()
  if (value === '') return ''
  return INT.test(value) ? String(Number(value)) : null
}

/** Min/max number of distinct cars; only valid ranges (min <= max) are committed. */
export function CountRangeFilter({ min: minProp, max: maxProp, onChange, delayMs = 400 }: CountRangeFilterProps) {
  const [min, setMin] = useState(minProp)
  const [max, setMax] = useState(maxProp)
  const [seen, setSeen] = useState({ minProp, maxProp })

  if (seen.minProp !== minProp || seen.maxProp !== maxProp) {
    setSeen({ minProp, maxProp })
    if (parse(min) !== minProp) setMin(minProp)
    if (parse(max) !== maxProp) setMax(maxProp)
  }

  const minValue = parse(min)
  const maxValue = parse(max)
  let minError: string | undefined
  let maxError: string | undefined
  if (minValue === null) minError = 'Whole number, 0 or more'
  if (maxValue === null) maxError = 'Whole number, 0 or more'
  if (!minError && !maxError && minValue !== '' && maxValue !== '' && Number(minValue) > Number(maxValue)) {
    maxError = 'Max must be at least min'
  }

  const onChangeRef = useRef(onChange)
  useEffect(() => {
    onChangeRef.current = onChange
  })

  const valid = !minError && !maxError
  useEffect(() => {
    if (!valid || minValue === null || maxValue === null) return
    if (minValue === minProp && maxValue === maxProp) return
    const id = setTimeout(() => onChangeRef.current({ cars_min: minValue, cars_max: maxValue }), delayMs)
    return () => clearTimeout(id)
  }, [valid, minValue, maxValue, minProp, maxProp, delayMs])

  return (
    <Stack direction="row" spacing={1}>
      <TextField
        size="small"
        label="Min cars"
        value={min}
        onChange={(event) => setMin(event.target.value)}
        error={Boolean(minError)}
        helperText={minError}
        slotProps={{ htmlInput: { inputMode: 'numeric', 'aria-label': 'Minimum number of cars' } }}
        sx={{ width: 120 }}
      />
      <TextField
        size="small"
        label="Max cars"
        value={max}
        onChange={(event) => setMax(event.target.value)}
        error={Boolean(maxError)}
        helperText={maxError}
        slotProps={{ htmlInput: { inputMode: 'numeric', 'aria-label': 'Maximum number of cars' } }}
        sx={{ width: 120 }}
      />
    </Stack>
  )
}
