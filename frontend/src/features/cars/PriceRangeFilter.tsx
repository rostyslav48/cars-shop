import InputAdornment from '@mui/material/InputAdornment'
import Stack from '@mui/material/Stack'
import TextField from '@mui/material/TextField'
import { useEffect, useRef, useState } from 'react'

interface PriceRangeFilterProps {
  /** Committed values in cents (from the URL), `''` when unset. */
  minCents: string
  maxCents: string
  onChange: (range: { price_min_cents: string; price_max_cents: string }) => void
  delayMs?: number
}

const DOLLARS = /^\d+(\.\d{1,2})?$/

/** Parses a dollar amount to cents; `''` for empty, `null` when invalid. */
function toCents(text: string): string | null {
  const value = text.trim()
  if (value === '') return ''
  if (!DOLLARS.test(value)) return null
  return String(Math.round(Number(value) * 100))
}

const toDollars = (cents: string) => (cents === '' ? '' : String(Number(cents) / 100))

/** Dollar inputs; the URL holds cents. Only valid ranges (min <= max) are committed. */
export function PriceRangeFilter({ minCents, maxCents, onChange, delayMs = 400 }: PriceRangeFilterProps) {
  const [min, setMin] = useState(toDollars(minCents))
  const [max, setMax] = useState(toDollars(maxCents))
  const [seen, setSeen] = useState({ minCents, maxCents })

  // The URL changed from outside (back/forward, clear): adopt it unless the text already means the same.
  if (seen.minCents !== minCents || seen.maxCents !== maxCents) {
    setSeen({ minCents, maxCents })
    if (toCents(min) !== minCents) setMin(toDollars(minCents))
    if (toCents(max) !== maxCents) setMax(toDollars(maxCents))
  }

  const minValue = toCents(min)
  const maxValue = toCents(max)
  let minError: string | undefined
  let maxError: string | undefined
  if (minValue === null) minError = 'Enter a valid amount'
  if (maxValue === null) maxError = 'Enter a valid amount'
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
    if (minValue === minCents && maxValue === maxCents) return
    const id = setTimeout(
      () => onChangeRef.current({ price_min_cents: minValue, price_max_cents: maxValue }),
      delayMs,
    )
    return () => clearTimeout(id)
  }, [valid, minValue, maxValue, minCents, maxCents, delayMs])

  const adornment = { input: { startAdornment: <InputAdornment position="start">$</InputAdornment> } }

  return (
    <Stack direction="row" spacing={1}>
      <TextField
        size="small"
        label="Min price"
        value={min}
        onChange={(event) => setMin(event.target.value)}
        error={Boolean(minError)}
        helperText={minError}
        slotProps={{ ...adornment, htmlInput: { inputMode: 'decimal', 'aria-label': 'Min price in dollars' } }}
        sx={{ width: 130 }}
      />
      <TextField
        size="small"
        label="Max price"
        value={max}
        onChange={(event) => setMax(event.target.value)}
        error={Boolean(maxError)}
        helperText={maxError}
        slotProps={{ ...adornment, htmlInput: { inputMode: 'decimal', 'aria-label': 'Max price in dollars' } }}
        sx={{ width: 130 }}
      />
    </Stack>
  )
}
