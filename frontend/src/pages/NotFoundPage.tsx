import Button from '@mui/material/Button'
import { Link } from 'react-router'
import { PagePlaceholder } from './PagePlaceholder'

export function NotFoundPage() {
  return (
    <>
      <PagePlaceholder title="Page not found" />
      <Button component={Link} to="/cars" sx={{ mt: 2 }}>
        Back to cars
      </Button>
    </>
  )
}
