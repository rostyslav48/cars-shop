import { useQuery } from '@tanstack/react-query'
import type { IdName } from '../types/api'
import { api } from './client'

export const dealerKeys = {
  all: ['dealers'] as const,
  options: (search: string) => [...dealerKeys.all, 'options', search] as const,
  detail: (id: number) => [...dealerKeys.all, 'detail', id] as const,
}

export const dealersApi = {
  options: async (search: string, signal?: AbortSignal) =>
    (await api.get<{ data: IdName[] }>('/dealers/options', { params: { search }, signal })).data,
  get: async (id: number, signal?: AbortSignal) =>
    (await api.get<{ data: IdName }>(`/dealers/${id}`, { signal })).data,
}

/** Dealer autocomplete options (limit 20). The query errors with 404 while the endpoint is missing. */
export function useDealerOptions(search: string) {
  return useQuery({
    queryKey: dealerKeys.options(search),
    queryFn: ({ signal }) => dealersApi.options(search, signal),
    staleTime: 30_000,
  })
}

/** Resolves a dealer id from the URL to its name; failures are ignored (the id is shown instead). */
export function useDealerName(id: number | null) {
  return useQuery({
    queryKey: dealerKeys.detail(id ?? 0),
    queryFn: ({ signal }) => dealersApi.get(id as number, signal),
    enabled: id !== null,
    retry: false,
  })
}
