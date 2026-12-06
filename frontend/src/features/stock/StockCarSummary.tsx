import Box from '@mui/material/Box'
import Chip from '@mui/material/Chip'
import Stack from '@mui/material/Stack'
import Typography from '@mui/material/Typography'
import { useEnums } from '../../api/enums'
import { ColorSwatch } from '../../components/ColorSwatch'
import { formatCents } from '../../lib/formatCents'
import { labelOf } from '../../lib/labelOf'
import type { StockCar } from '../../types/api'

interface StockCarSummaryProps {
  car: StockCar
  count: number
  priceCents: number
  /** Used when the API row has no manufacturer (the `409` payload). */
  manufacturerName?: string
}

/** One stock row's car, count and price; shared by the dealer's stock list and the 409 popup. */
export function StockCarSummary({ car, count, priceCents, manufacturerName }: StockCarSummaryProps) {
  const enums = useEnums()
  const colorLabel = labelOf(enums.data?.colors, car.color)
  const manufacturer = car.manufacturer?.name ?? manufacturerName
  return (
    <Box sx={{ display: 'flex', flexWrap: 'wrap', gap: 1, justifyContent: 'space-between', minWidth: 0, flexGrow: 1 }}>
      <Box sx={{ minWidth: 0 }}>
        {manufacturer && (
          <Typography variant="overline" color="text.secondary" sx={{ lineHeight: 1.4, display: 'block' }}>
            {manufacturer}
          </Typography>
        )}
        <Typography sx={{ fontWeight: 600, overflowWrap: 'anywhere' }}>{car.name}</Typography>
        <Stack direction="row" useFlexGap sx={{ flexWrap: 'wrap', gap: 1.5, alignItems: 'center', mt: 0.25 }}>
          <Typography variant="body2">Size {labelOf(enums.data?.sizes, car.size)}</Typography>
          <Stack direction="row" spacing={0.75} sx={{ alignItems: 'center' }}>
            <ColorSwatch code={car.color} label={colorLabel} />
            <Typography variant="body2">{colorLabel}</Typography>
          </Stack>
          <Typography variant="body2">{labelOf(enums.data?.engine_types, car.engine_type)}</Typography>
        </Stack>
      </Box>
      <Stack sx={{ alignItems: { xs: 'flex-start', sm: 'flex-end' } }}>
        {count === 0 ? (
          <Chip size="small" color="warning" variant="outlined" label="Sold out" />
        ) : (
          <Typography variant="body2" data-testid="stock-count">
            {count} in stock
          </Typography>
        )}
        <Typography sx={{ fontWeight: 600 }} data-testid="stock-price">
          {formatCents(priceCents)}
        </Typography>
      </Stack>
    </Box>
  )
}
