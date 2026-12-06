import Paper from '@mui/material/Paper'
import Typography from '@mui/material/Typography'
import type { Dealer } from '../../types/api'

interface DealerStockSectionProps {
  dealer: Dealer
}

/** Mount point for the dealer's stock; F4 replaces this placeholder with the real management UI. */
export function DealerStockSection({ dealer }: DealerStockSectionProps) {
  return (
    <Paper variant="outlined" sx={{ p: 2 }} component="section" aria-labelledby="stock-heading" data-dealer-id={dealer.id}>
      <Typography id="stock-heading" variant="h6" component="h2" gutterBottom>
        Stock
      </Typography>
      <Typography color="text.secondary">Stock management comes in F4.</Typography>
    </Paper>
  )
}
