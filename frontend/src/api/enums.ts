import { useQuery } from '@tanstack/react-query'
import type { Enums } from '../types/api'
import { api } from './client'

export const enumKeys = { all: ['enums'] as const }

export function useEnums() {
  return useQuery({
    queryKey: enumKeys.all,
    queryFn: ({ signal }) => api.get<Enums>('/enums', { signal }),
    staleTime: Infinity,
    gcTime: Infinity,
  })
}
