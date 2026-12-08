import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import type { IdName, Manufacturer, Paginated } from '../types/api'
import { api, type QueryParams } from './client'

export interface ManufacturerInput {
  name: string
}

export const manufacturerKeys = {
  all: ['manufacturers'] as const,
  lists: () => [...manufacturerKeys.all, 'list'] as const,
  list: (params: QueryParams) => [...manufacturerKeys.lists(), params] as const,
  options: () => [...manufacturerKeys.all, 'options'] as const,
  detail: (id: number) => [...manufacturerKeys.all, 'detail', id] as const,
}

export const manufacturersApi = {
  list: (params: QueryParams, signal?: AbortSignal) =>
    api.get<Paginated<Manufacturer>>('/manufacturers', { params, signal }),
  get: (id: number) => api.get<Manufacturer>(`/manufacturers/${id}`),
  create: (input: ManufacturerInput) =>
    api.post<Manufacturer>('/manufacturers', input),
  update: (id: number, input: ManufacturerInput) =>
    api.put<Manufacturer>(`/manufacturers/${id}`, input),
  remove: (id: number) => api.delete(`/manufacturers/${id}`),
  options: () => api.get<IdName[]>('/manufacturers/options'),
}

export function useManufacturers(params: QueryParams) {
  return useQuery({
    queryKey: manufacturerKeys.list(params),
    queryFn: ({ signal }) => manufacturersApi.list(params, signal),
    placeholderData: keepPreviousData,
  })
}

export function useManufacturer(id: number | null) {
  return useQuery({
    queryKey: manufacturerKeys.detail(id ?? 0),
    queryFn: () => manufacturersApi.get(id as number),
    enabled: id !== null,
  })
}

export function useManufacturerOptions() {
  return useQuery({ queryKey: manufacturerKeys.options(), queryFn: manufacturersApi.options })
}

export function useCreateManufacturer() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: manufacturersApi.create,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: manufacturerKeys.all }),
  })
}

export function useUpdateManufacturer() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: ({ id, input }: { id: number; input: ManufacturerInput }) =>
      manufacturersApi.update(id, input),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: manufacturerKeys.all }),
  })
}

export function useDeleteManufacturer() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: manufacturersApi.remove,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: manufacturerKeys.all }),
  })
}
