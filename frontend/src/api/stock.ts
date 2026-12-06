import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import type { Paginated, Stock } from '../types/api'
import { api, type QueryParams } from './client'
import { carKeys } from './cars'
import { dealerKeys } from './dealers'
import { stockKeys } from './stockKeys'

export interface StockCreateInput {
  car_id: number
  count: number
  price_cents: number
}

export type StockPatchInput = Partial<Pick<StockCreateInput, 'count' | 'price_cents'>>

export const stockApi = {
  list: (dealerId: number, params: QueryParams, signal?: AbortSignal) =>
    api.get<Paginated<Stock>>(`/dealers/${dealerId}/stock`, { params, signal }),
  create: async (dealerId: number, input: StockCreateInput) =>
    (await api.post<{ data: Stock }>(`/dealers/${dealerId}/stock`, input)).data,
  update: async (id: number, input: StockPatchInput) => (await api.patch<{ data: Stock }>(`/stock/${id}`, input)).data,
  remove: (id: number) => api.delete(`/stock/${id}`),
  bulkDelete: (ids: number[]) => api.post<void>('/stock/bulk-delete', { ids }),
}

export function useDealerStock(dealerId: number, params: QueryParams) {
  return useQuery({
    queryKey: stockKeys.list(dealerId, params),
    queryFn: ({ signal }) => stockApi.list(dealerId, params, signal),
    placeholderData: keepPreviousData,
  })
}

/** Ids of every car the dealer already stocks (all pages, sold-out rows included). */
export function useStockedCarIds(dealerId: number, enabled: boolean) {
  return useQuery({
    queryKey: [...stockKeys.all, 'dealer', dealerId, 'car-ids'] as const,
    enabled,
    queryFn: async ({ signal }) => {
      const ids = new Set<number>()
      let page = 1
      let lastPage: number
      do {
        const result = await stockApi.list(dealerId, { page, per_page: 100 }, signal)
        for (const row of result.data) ids.add(row.car.id)
        lastPage = result.meta.last_page
        page += 1
      } while (page <= lastPage)
      return ids
    },
  })
}

/** Stock changes move dealer counts/prices and car prices, so all three families are refreshed. */
function useInvalidateStockViews() {
  const queryClient = useQueryClient()
  return () =>
    Promise.all([
      queryClient.invalidateQueries({ queryKey: stockKeys.all }),
      queryClient.invalidateQueries({ queryKey: dealerKeys.all }),
      queryClient.invalidateQueries({ queryKey: carKeys.all }),
    ])
}

export function useCreateStock(dealerId: number) {
  const invalidate = useInvalidateStockViews()
  return useMutation({
    mutationFn: (input: StockCreateInput) => stockApi.create(dealerId, input),
    onSuccess: invalidate,
  })
}

export function useUpdateStock() {
  const invalidate = useInvalidateStockViews()
  return useMutation({
    mutationFn: ({ id, input }: { id: number; input: StockPatchInput }) => stockApi.update(id, input),
    onSuccess: invalidate,
  })
}

export function useDeleteStock() {
  const invalidate = useInvalidateStockViews()
  return useMutation({ mutationFn: stockApi.remove, onSuccess: invalidate })
}

export function useBulkDeleteStock() {
  const invalidate = useInvalidateStockViews()
  return useMutation({ mutationFn: stockApi.bulkDelete, onSuccess: invalidate })
}
