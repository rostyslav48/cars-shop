import DeleteIcon from '@mui/icons-material/Delete'
import EditIcon from '@mui/icons-material/Edit'
import Button from '@mui/material/Button'
import Card from '@mui/material/Card'
import CardActions from '@mui/material/CardActions'
import CardContent from '@mui/material/CardContent'
import IconButton from '@mui/material/IconButton'
import Stack from '@mui/material/Stack'
import Typography from '@mui/material/Typography'
import { Link } from 'react-router'
import { ColorSwatch } from '../../components/ColorSwatch'
import { formatCents } from '../../lib/formatCents'
import type { Car, Enums } from '../../types/api'

interface CarCardProps {
  car: Car
  enums: Enums | undefined
  onEdit: (car: Car) => void
  onDelete: (car: Car) => void
}

const labelOf = (options: { value: string; label: string }[] | undefined, value: string) =>
  options?.find((o) => o.value === value)?.label ?? value

export function CarCard({ car, enums, onEdit, onDelete }: CarCardProps) {
  const colorLabel = labelOf(enums?.colors, car.color)
  const price = car.min_price_cents
  return (
    <Card variant="outlined" sx={{ height: '100%', display: 'flex', flexDirection: 'column' }} data-testid="car-card">
      <CardContent sx={{ flexGrow: 1 }}>
        <Typography variant="overline" color="text.secondary">
          {car.manufacturer.name}
        </Typography>
        <Typography variant="h6" component="h2" sx={{ lineHeight: 1.2, mb: 1 }}>
          {car.name}
        </Typography>
        <Stack spacing={0.5}>
          <Typography variant="body2">Size: {labelOf(enums?.sizes, car.size)}</Typography>
          <Stack direction="row" spacing={1} sx={{ alignItems: 'center' }}>
            <ColorSwatch code={car.color} label={colorLabel} />
            <Typography variant="body2">{colorLabel}</Typography>
          </Stack>
          <Typography variant="body2">Engine: {labelOf(enums?.engine_types, car.engine_type)}</Typography>
          <Typography variant="body2" color="text.secondary">
            {car.dealers_count ?? 0} {car.dealers_count === 1 ? 'dealer' : 'dealers'}
          </Typography>
        </Stack>
        <Typography variant="subtitle1" sx={{ mt: 1.5, fontWeight: 600 }} data-testid="car-price">
          {price === null || price === undefined ? 'Not in stock' : `from ${formatCents(price)}`}
        </Typography>
      </CardContent>
      <CardActions sx={{ justifyContent: 'space-between', flexWrap: 'wrap' }}>
        <Button size="small" component={Link} to={`/dealers?car_id=${car.id}&sort=price`}>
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
