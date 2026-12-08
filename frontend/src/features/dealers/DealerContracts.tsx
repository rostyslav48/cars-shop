import Autocomplete from '@mui/material/Autocomplete'
import Button from '@mui/material/Button'
import Chip from '@mui/material/Chip'
import Paper from '@mui/material/Paper'
import Stack from '@mui/material/Stack'
import TextField from '@mui/material/TextField'
import Typography from '@mui/material/Typography'
import { useState } from 'react'
import { ApiError } from '../../api/client'
import { useLinkManufacturer, useUnlinkManufacturer } from '../../api/dealers'
import { useManufacturerOptions } from '../../api/manufacturers'
import { ConfirmDeleteDialog } from '../../components/ConfirmDeleteDialog'
import { useBlockedAction } from '../../hooks/useBlockedAction'
import { useNotify } from '../../hooks/useNotify'
import type { Dealer, IdName } from '../../types/api'

interface DealerContractsProps {
  dealer: Dealer
}

export function DealerContracts({ dealer }: DealerContractsProps) {
  const notify = useNotify()
  const options = useManufacturerOptions()
  const link = useLinkManufacturer(dealer.id)
  const unlink = useUnlinkManufacturer(dealer.id)
  const [picked, setPicked] = useState<IdName | null>(null)
  const [linkError, setLinkError] = useState<string | null>(null)
  const [unlinkError, setUnlinkError] = useState<string | null>(null)
  // The target outlives `unlinkOpen` so the dialog keeps its text while it fades out.
  const [unlinkTarget, setUnlinkTarget] = useState<IdName | null>(null)
  const [unlinkOpen, setUnlinkOpen] = useState(false)
  const blocked = useBlockedAction()

  const linked = dealer.manufacturers ?? []
  const available = (options.data ?? []).filter((m) => !linked.some((l) => l.id === m.id))

  const submitLink = () => {
    if (!picked) return
    setLinkError(null)
    link.mutate(picked.id, {
      onSuccess: (manufacturer) => {
        notify.success(`Linked ${manufacturer.name}`)
        setPicked(null)
      },
      onError: (error) => {
        const detail = error instanceof ApiError ? Object.values(error.errors ?? {}).flat().join(' ') : ''
        setLinkError(detail || error.message)
      },
    })
  }

  const closeUnlink = () => {
    setUnlinkOpen(false)
    setUnlinkError(null)
  }

  const confirmUnlink = () => {
    if (!unlinkTarget) return
    const manufacturer = unlinkTarget
    unlink.mutate(manufacturer.id, {
      onSuccess: () => {
        notify.success(`Unlinked ${manufacturer.name}`)
        closeUnlink()
      },
      onError: (error) => {
        const handled = blocked.handleError(error, {
          title: `${manufacturer.name} can't be unlinked while its cars are in stock`,
          message: `${dealer.name} still stocks cars of ${manufacturer.name}. Delete those stock rows to unlink the manufacturer.`,
          manufacturerName: manufacturer.name,
          actionLabel: 'unlink',
          retry: () => unlink.mutateAsync(manufacturer.id),
          onResolved: () => notify.success(`Unlinked ${manufacturer.name}`),
        })
        if (handled) closeUnlink()
        else setUnlinkError(error.message)
      },
    })
  }

  return (
    <Paper variant="outlined" sx={{ p: 2 }} component="section" aria-labelledby="contracts-heading">
      <Typography id="contracts-heading" variant="h6" component="h2" gutterBottom>
        Contracts
      </Typography>
      <Typography variant="body2" color="text.secondary" sx={{ mb: 1.5 }}>
        Manufacturers this dealer is allowed to sell.
      </Typography>
      <Stack direction="row" useFlexGap sx={{ flexWrap: 'wrap', gap: 1, mb: 2 }} data-testid="contract-chips">
        {linked.length === 0 && <Typography color="text.secondary">No manufacturers linked yet.</Typography>}
        {linked.map((m) => (
          <Chip
            key={m.id}
            label={m.name}
            onDelete={() => {
              setUnlinkTarget(m)
              setUnlinkOpen(true)
            }}
            disabled={unlink.isPending}
          />
        ))}
      </Stack>
      <Stack direction={{ xs: 'column', sm: 'row' }} spacing={1} sx={{ alignItems: { sm: 'flex-start' } }}>
        <Autocomplete
          size="small"
          sx={{ minWidth: 240 }}
          options={available}
          value={picked}
          loading={options.isPending}
          getOptionLabel={(o) => o.name}
          isOptionEqualToValue={(a, b) => a.id === b.id}
          onChange={(_, value) => {
            setPicked(value)
            setLinkError(null)
          }}
          renderInput={(params) => (
            <TextField {...params} label="Link manufacturer" error={Boolean(linkError)} helperText={linkError} />
          )}
        />
        <Button variant="contained" onClick={submitLink} disabled={!picked || link.isPending}>
          Link
        </Button>
      </Stack>
      <ConfirmDeleteDialog
        open={unlinkOpen}
        title="Unlink manufacturer"
        message={`Unlink ${unlinkTarget?.name ?? ''} from ${dealer.name}?`}
        confirmLabel="Unlink"
        pending={unlink.isPending}
        error={unlinkError}
        onConfirm={confirmUnlink}
        onClose={closeUnlink}
      />
      {blocked.dialog}
    </Paper>
  )
}
