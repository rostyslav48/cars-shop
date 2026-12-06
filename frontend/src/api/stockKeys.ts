/** Query-key root for dealer stock. */
export const stockKeys = {
  all: ['stock'] as const,
  list: (dealerId: number, params: Record<string, unknown>) => [...stockKeys.all, 'dealer', dealerId, params] as const,
}
