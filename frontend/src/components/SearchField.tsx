import SearchIcon from '@mui/icons-material/Search'
import InputAdornment from '@mui/material/InputAdornment'
import TextField from '@mui/material/TextField'
import { useEffect, useRef, useState } from 'react'

interface SearchFieldProps {
  /** Committed value (from the URL). */
  value: string
  /** Called once per committed value (after a pause or on blur); parents push one history entry. */
  onChange: (value: string) => void
  label?: string
  delayMs?: number
}

/** Local text state; the committed value is pushed up after the user stops typing. */
export function SearchField({ value, onChange, label = 'Search', delayMs = 300 }: SearchFieldProps) {
  const [text, setText] = useState(value)
  const [seenValue, setSeenValue] = useState(value)

  // The URL changed from outside (back/forward, reset): adopt it.
  if (value !== seenValue) {
    setSeenValue(value)
    setText(value)
  }

  // Keep the timer independent of the parent's callback identity.
  const onChangeRef = useRef(onChange)
  useEffect(() => {
    onChangeRef.current = onChange
  })

  useEffect(() => {
    if (text.trim() === value) return
    const id = setTimeout(() => onChangeRef.current(text), delayMs)
    return () => clearTimeout(id)
  }, [text, value, delayMs])

  const flush = () => {
    if (text.trim() !== value) onChange(text)
  }

  return (
    <TextField
      size="small"
      label={label}
      value={text}
      onChange={(event) => setText(event.target.value)}
      onBlur={flush}
      slotProps={{
        input: {
          startAdornment: (
            <InputAdornment position="start">
              <SearchIcon fontSize="small" />
            </InputAdornment>
          ),
        },
      }}
    />
  )
}
