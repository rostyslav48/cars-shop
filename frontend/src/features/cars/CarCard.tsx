import DeleteIcon from '@mui/icons-material/Delete'
import EditIcon from '@mui/icons-material/Edit'
import Button from '@mui/material/Button'
import Card from '@mui/material/Card'
import CardActions from '@mui/material/CardActions'
import CardContent from '@mui/material/CardContent'
import Chip from '@mui/material/Chip'
import IconButton from '@mui/material/IconButton'
import Stack from '@mui/material/Stack'
import Typography from '@mui/material/Typography'
import { Link } from 'react-router'
import { ColorSwatch } from '../../components/ColorSwatch'
import { formatCents } from '../../lib/formatCents'
import { carEnums } from '../../lib/carEnums'
import type { Car } from '../../types/api'

interface CarCardProps {
  car: Car
  onEdit: (car: Car) => void
  onDelete: (car: Car) => void
}

const labelOf = (options: { value: string; label: string }[] | undefined, value: string) =>
  options?.find((o) => o.value === value)?.label ?? value

export function CarCard({ car, onEdit, onDelete }: CarCardProps) {
  const colorLabel = labelOf(carEnums.colors, car.color)
  const price = car.min_price_cents
  // Stocked somewhere, but every row is at count 0.
  const soldOut = (car.dealers_count ?? 0) > 0 && car.stock_count === 0
  return (
    <Card
      variant="outlined"
      sx={{ height: '100%', display: 'flex', flexDirection: 'column', position: 'relative', bgcolor: soldOut ? 'grey.50' : undefined }}
      data-testid="car-card"
      data-sold-out={soldOut ? 'true' : undefined}
    >
      {soldOut && (
        <Chip
          label="Sold out"
          size="small"
          color="error"
          data-testid="sold-out-sticker"
          sx={{ position: 'absolute', top: 12, right: 12, zIndex: 1, fontWeight: 700, textTransform: 'uppercase', letterSpacing: 0.5 }}
        />
      )}
      <CardContent
        sx={{ flexGrow: 1, ...(soldOut && { filter: 'grayscale(1)', '& .MuiTypography-root': { color: 'text.secondary' } }) }}
      >
        <Typography variant="overline" color="text.secondary">
          {car.manufacturer.name}
        </Typography>
        <Typography variant="h6" component="h2" sx={{ lineHeight: 1.2, mb: 1 }}>
          {car.name}
        </Typography>
        <Stack spacing={0.5}>
          <Typography variant="body2">Size: {labelOf(carEnums.sizes, car.size)}</Typography>
          <Stack direction="row" spacing={1} sx={{ alignItems: 'center' }}>
            <ColorSwatch code={car.color} label={colorLabel} />
            <Typography variant="body2">{colorLabel}</Typography>
          </Stack>
          <Typography variant="body2">Engine: {labelOf(carEnums.engine_types, car.engine_type)}</Typography>
          <Typography variant="body2" color="text.secondary">
            {car.dealers_count ?? 0} {car.dealers_count === 1 ? 'dealer' : 'dealers'}
          </Typography>
        </Stack>
        <Typography variant="subtitle1" sx={{ mt: 1.5, fontWeight: 600 }} data-testid="car-price">
          {price === null || price === undefined ? 'Not in stock' : `from ${formatCents(price)}`}
        </Typography>
      </CardContent>
      <CardActions sx={{ justifyContent: 'space-between', flexWrap: 'wrap' }}>
        <Button size="small" component={Link} to={`/dealers?car_id=${car.id}&sort=-stock_count`}>
          Dealers that sell this
        </Button>
        <span>
          <IconButton aria-label={`Edit ${car.name}`} onClick={() => onEdit(car)}>
            <EditIcon fontSize="small" />
          </IconButton>
          <IconButton aria-label={`Delete ${car.name}`} onClick={() => onDelete(car)}>
            <DeleteIcon fontSize="small" />
          </IconButton>
        </span>
      </CardActions>
    </Card>
  )
}
