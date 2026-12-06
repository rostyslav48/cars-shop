import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import type { Dealer, IdName, Locations, Paginated } from '../types/api'
import { api, type QueryParams } from './client'
import { carKeys } from './cars'
import { stockKeys } from './stockKeys'

export interface DealerInput {
  name: string
  city: string
  country: string
  employees_count: number
}

export const dealerKeys = {
  all: ['dealers'] as const,
  lists: () => [...dealerKeys.all, 'list'] as const,
  list: (params: QueryParams) => [...dealerKeys.lists(), params] as const,
  locations: (country: string) => [...dealerKeys.all, 'locations', country] as const,
  options: (search: string) => [...dealerKeys.all, 'options', search] as const,
  detail: (id: number) => [...dealerKeys.all, 'detail', id] as const,
}

export const dealersApi = {
  list: (params: QueryParams, signal?: AbortSignal) =>
    api.get<Paginated<Dealer>>('/dealers', { params, signal }),
  locations: (country: string, signal?: AbortSignal) =>
    api.get<Locations>('/dealers/locations', { params: { country }, signal }),
  options: async (search: string, signal?: AbortSignal) =>
    (await api.get<{ data: IdName[] }>('/dealers/options', { params: { search }, signal })).data,
  get: async (id: number, signal?: AbortSignal) =>
    (await api.get<{ data: Dealer }>(`/dealers/${id}`, { signal })).data,
  create: async (input: DealerInput) => (await api.post<{ data: Dealer }>('/dealers', input)).data,
  update: async (id: number, input: DealerInput) =>
    (await api.put<{ data: Dealer }>(`/dealers/${id}`, input)).data,
  remove: (id: number) => api.delete(`/dealers/${id}`),
  link: async (id: number, manufacturerId: number) =>
    (await api.post<{ data: IdName }>(`/dealers/${id}/manufacturers`, { manufacturer_id: manufacturerId })).data,
  unlink: (id: number, manufacturerId: number) => api.delete(`/dealers/${id}/manufacturers/${manufacturerId}`),
}

export function useDealers(params: QueryParams) {
  return useQuery({
    queryKey: dealerKeys.list(params),
    queryFn: ({ signal }) => dealersApi.list(params, signal),
    placeholderData: keepPreviousData,
  })
}

/** Distinct countries; cities narrowed by `country` (`''` = all). */
export function useLocations(country: string) {
  return useQuery({
    queryKey: dealerKeys.locations(country),
    queryFn: ({ signal }) => dealersApi.locations(country, signal),
    placeholderData: keepPreviousData,
  })
}

/** Dealer autocomplete options (limit 20). */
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

export function useDealer(id: number) {
  return useQuery({
    queryKey: dealerKeys.detail(id),
    queryFn: ({ signal }) => dealersApi.get(id, signal),
    retry: false,
  })
}

function useInvalidateDealers() {
  const queryClient = useQueryClient()
  return () =>
    Promise.all([
      queryClient.invalidateQueries({ queryKey: dealerKeys.all }),
      queryClient.invalidateQueries({ queryKey: carKeys.all }),
      queryClient.invalidateQueries({ queryKey: stockKeys.all }),
    ])
}

export function useCreateDealer() {
  const invalidate = useInvalidateDealers()
  return useMutation({ mutationFn: dealersApi.create, onSuccess: invalidate })
}

export function useUpdateDealer() {
  const invalidate = useInvalidateDealers()
  return useMutation({
    mutationFn: ({ id, input }: { id: number; input: DealerInput }) => dealersApi.update(id, input),
    onSuccess: invalidate,
  })
}

/** The deleted dealer's own detail and stock queries are skipped: refetching them would only 404. */
export function useDeleteDealer() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: dealersApi.remove,
    onSuccess: (_data, id) => {
      const isDeadDealer = (key: readonly unknown[]) =>
        (key[0] === 'dealers' && key[1] === 'detail' && key[2] === id) ||
        (key[0] === stockKeys.all[0] && key[1] === 'dealer' && key[2] === id)
      return Promise.all(
        [dealerKeys.all, carKeys.all, stockKeys.all].map((queryKey) =>
          queryClient.invalidateQueries({ queryKey, predicate: (query) => !isDeadDealer(query.queryKey) }),
        ),
      )
    },
  })
}

export function useLinkManufacturer(dealerId: number) {
  const invalidate = useInvalidateDealers()
  return useMutation({
    mutationFn: (manufacturerId: number) => dealersApi.link(dealerId, manufacturerId),
    onSuccess: invalidate,
  })
}

export function useUnlinkManufacturer(dealerId: number) {
  const invalidate = useInvalidateDealers()
  return useMutation({
    mutationFn: (manufacturerId: number) => dealersApi.unlink(dealerId, manufacturerId),
    onSuccess: invalidate,
  })
}
