import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import type { Car, Paginated } from '../types/api'
import { api, type QueryParams } from './client'

export interface CarInput {
  name: string
  size: string
  color: string
  engine_type: string
}

export interface CarCreateInput extends CarInput {
  manufacturer_id: number
}

export const carKeys = {
  all: ['cars'] as const,
  lists: () => [...carKeys.all, 'list'] as const,
  list: (params: QueryParams) => [...carKeys.lists(), params] as const,
  detail: (id: number) => [...carKeys.all, 'detail', id] as const,
}

export const carsApi = {
  list: (params: QueryParams, signal?: AbortSignal) =>
    api.get<Paginated<Car>>('/cars', { params, signal }),
  get: async (id: number) => (await api.get<{ data: Car }>(`/cars/${id}`)).data,
  create: async (input: CarCreateInput) => (await api.post<{ data: Car }>('/cars', input)).data,
  update: async (id: number, input: CarInput) =>
    (await api.put<{ data: Car }>(`/cars/${id}`, input)).data,
  remove: (id: number) => api.delete(`/cars/${id}`),
}

/** Resolves a car id from the URL to the car; failures are ignored (the id is shown instead). */
export function useCarById(id: number | null) {
  return useQuery({
    queryKey: carKeys.detail(id ?? 0),
    queryFn: () => carsApi.get(id as number),
    enabled: id !== null,
    retry: false,
  })
}

export function useCars(params: QueryParams) {
  return useQuery({
    queryKey: carKeys.list(params),
    queryFn: ({ signal }) => carsApi.list(params, signal),
    placeholderData: keepPreviousData,
  })
}

export function useCreateCar() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: carsApi.create,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: carKeys.all }),
  })
}

export function useUpdateCar() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: ({ id, input }: { id: number; input: CarInput }) => carsApi.update(id, input),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: carKeys.all }),
  })
}

export function useDeleteCar() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: carsApi.remove,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: carKeys.all }),
  })
}
