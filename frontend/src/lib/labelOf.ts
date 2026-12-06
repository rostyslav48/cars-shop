import type { EnumOption } from '../types/api'

export const labelOf = (options: readonly EnumOption[] | undefined, value: string) =>
  options?.find((o) => o.value === value)?.label ?? value
