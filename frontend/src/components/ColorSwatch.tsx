import Box from '@mui/material/Box'
import { swatchBackground } from '../lib/carColors'

export function ColorSwatch({ code, label }: { code: string; label: string }) {
  return (
    <Box
      component="span"
      role="img"
      aria-label={label}
      data-color={code}
      sx={{
        display: 'inline-block',
        width: 14,
        height: 14,
        borderRadius: '50%',
        border: '1px solid',
        borderColor: 'divider',
        background: swatchBackground(code),
        flexShrink: 0,
      }}
    />
  )
}
