import Paper from '@mui/material/Paper'
import Skeleton from '@mui/material/Skeleton'
import Table from '@mui/material/Table'
import TableBody from '@mui/material/TableBody'
import TableCell from '@mui/material/TableCell'
import TableContainer from '@mui/material/TableContainer'
import TableHead from '@mui/material/TableHead'
import TablePagination from '@mui/material/TablePagination'
import TableRow from '@mui/material/TableRow'
import Typography from '@mui/material/Typography'
import type { ReactNode } from 'react'
import { ErrorAlert } from './ErrorAlert'
import type { Paginated } from '../types/api'

export interface Column<T> {
  key: string
  header: ReactNode
  align?: 'left' | 'right' | 'center'
  width?: number | string
  render: (row: T) => ReactNode
}

interface DataTableProps<T> {
  columns: readonly Column<T>[]
  rows: T[] | undefined
  getRowId: (row: T) => number | string
  meta: Paginated<T>['meta'] | undefined
  isLoading: boolean
  isFetching?: boolean
  error: Error | null
  onRetry: () => void
  /** Offered instead of Retry when the API rejects the (URL-supplied) filters with 422. */
  onClearFilters?: () => void
  onPageChange: (page: number) => void
  onPerPageChange: (perPage: number) => void
  perPageOptions?: readonly number[]
  emptyMessage?: string
  skeletonRows?: number
  /** Rows shown greyed out: grey background and secondary text; links and buttons keep their colours. */
  isRowMuted?: (row: T) => boolean
}

export function DataTable<T>({
  columns,
  rows,
  getRowId,
  meta,
  isLoading,
  isFetching = false,
  error,
  onRetry,
  onClearFilters,
  onPageChange,
  onPerPageChange,
  perPageOptions = [5, 10, 20, 50],
  emptyMessage = 'Nothing found.',
  skeletonRows = 5,
  isRowMuted,
}: DataTableProps<T>) {
  if (error && !rows) {
    return (
      <ErrorAlert error={error} onRetry={onRetry} onClearFilters={onClearFilters} />
    )
  }

  const perPage = meta?.per_page ?? perPageOptions[0]
  const options = perPageOptions.includes(perPage) ? perPageOptions : [...perPageOptions, perPage].sort((a, b) => a - b)

  return (
    <Paper variant="outlined">
      <TableContainer sx={{ opacity: isFetching && !isLoading ? 0.6 : 1, transition: 'opacity 150ms' }}>
        <Table size="small">
          <TableHead>
            <TableRow>
              {columns.map((column) => (
                <TableCell key={column.key} align={column.align} sx={{ width: column.width, fontWeight: 600 }}>
                  {column.header}
                </TableCell>
              ))}
            </TableRow>
          </TableHead>
          <TableBody>
            {isLoading &&
              Array.from({ length: skeletonRows }, (_, index) => (
                <TableRow key={index} data-testid="table-skeleton">
                  {columns.map((column) => (
                    <TableCell key={column.key}>
                      <Skeleton />
                    </TableCell>
                  ))}
                </TableRow>
              ))}
            {!isLoading && rows?.length === 0 && (
              <TableRow>
                <TableCell colSpan={columns.length} align="center" sx={{ py: 4 }}>
                  <Typography color="text.secondary">{emptyMessage}</Typography>
                </TableCell>
              </TableRow>
            )}
            {!isLoading &&
              rows?.map((row) => (
                <TableRow
                  key={getRowId(row)}
                  hover
                  data-muted={isRowMuted?.(row) ? 'true' : undefined}
                  sx={isRowMuted?.(row) ? { bgcolor: 'grey.100', '& > td': { color: 'text.secondary' } } : undefined}
                >
                  {columns.map((column) => (
                    <TableCell key={column.key} align={column.align}>
                      {column.render(row)}
                    </TableCell>
                  ))}
                </TableRow>
              ))}
          </TableBody>
        </Table>
      </TableContainer>
      {error && rows && (
        <ErrorAlert error={error} onRetry={onRetry} onClearFilters={onClearFilters} />
      )}
      <TablePagination
        component="div"
        count={meta?.total ?? 0}
        page={meta ? meta.current_page - 1 : 0}
        rowsPerPage={perPage}
        rowsPerPageOptions={[...options]}
        onPageChange={(_, page) => onPageChange(page + 1)}
        onRowsPerPageChange={(event) => onPerPageChange(Number(event.target.value))}
        labelRowsPerPage="Rows"
        sx={{
          '.MuiTablePagination-toolbar': { flexWrap: 'wrap', justifyContent: 'flex-end', px: 1 },
          '.MuiTablePagination-spacer': { display: { xs: 'none', sm: 'block' } },
          '.MuiTablePagination-actions': { ml: { xs: 1, sm: 2.5 } },
        }}
      />
    </Paper>
  )
}
