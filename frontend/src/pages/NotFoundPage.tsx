import Button from '@mui/material/Button'
import { Link } from 'react-router'
import { PagePlaceholder } from './PagePlaceholder'
import { useDocumentTitle } from '../hooks/useDocumentTitle'

export function NotFoundPage() {
  useDocumentTitle('Not found')
  return (
    <>
      <PagePlaceholder title="Page not found" />
      <Button component={Link} to="/cars" sx={{ mt: 2 }}>
        Back to cars
      </Button>
    </>
  )
}
