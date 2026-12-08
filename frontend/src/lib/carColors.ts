/** Approximate swatch colours for the NCIC colour codes in `carEnums.colors`. */
const SWATCHES: Record<string, string> = {
  AME: '#9966cc',
  BGE: '#e8dcc0',
  BLK: '#111111',
  BLU: '#1e56c8',
  DBL: '#0b2a6b',
  LBL: '#8fc4ee',
  BRO: '#a0702f',
  BRN: '#6b4226',
  BUR: '#800020',
  COP: '#b87333',
  CRM: '#fff3c9',
  GLD: '#d4af37',
  GRY: '#808080',
  GRN: '#2e8b3d',
  DGR: '#14532d',
  LGR: '#90d68f',
  MAR: '#5c0f1e',
  ONG: '#f28a1d',
  PNK: '#f4a6c0',
  PLE: '#7b3fa0',
  RED: '#d12a2a',
  SIL: '#c0c4c8',
  TAN: '#c8a37a',
  TEA: '#168a8a',
  TRQ: '#2cc5c5',
  WHI: '#ffffff',
  YEL: '#f3d51b',
}

export const MULTICOLOR_GRADIENT =
  'conic-gradient(#d12a2a, #f3d51b, #2e8b3d, #1e56c8, #7b3fa0, #d12a2a)'

export function swatchBackground(code: string): string {
  return code === 'MUL' ? MULTICOLOR_GRADIENT : (SWATCHES[code] ?? '#cccccc')
}
