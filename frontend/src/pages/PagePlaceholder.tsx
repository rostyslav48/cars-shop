import Typography from '@mui/material/Typography'

export function PagePlaceholder({ title }: { title: string }) {
  return <Typography variant="h4" component="h1">{title}</Typography>
}
