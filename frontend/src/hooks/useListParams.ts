import { useCallback, useEffect, useMemo } from 'react'
import { useSearchParams } from 'react-router'
import type { QueryParams } from '../api/client'
import { useUpdateSearchParams, type SearchParamsMutation } from './useUpdateSearchParams'

export const DEFAULT_PER_PAGE = 20
export const MAX_PER_PAGE = 100

export interface ListParamsConfig<K extends string> {
  filterKeys: readonly K[]
  defaultSort: string
  /** Sort values the API accepts (e.g. `name`, `-name`); anything else falls back to the default. */
  allowedSorts: readonly string[]
  defaultPerPage?: number
}

export type Filters<K extends string> = Record<K, string>

export interface ListParams<K extends string> {
  filters: Filters<K>
  sort: string
  page: number
  perPage: number
  /** Same names as the API; empty values omitted. Feeds the query key and the request. */
  apiParams: QueryParams
  /**
   * Changing any filter resets the page to 1. Pushes a history entry; `replace` only for normalising
   * the URL (dropping a value that turned out invalid).
   */
  setFilters: (patch: Partial<Filters<K>>, options?: { replace?: boolean }) => void
  setSort: (sort: string) => void
  /** Pushes; `replace` when correcting a page that no longer exists. */
  setPage: (page: number, options?: { replace?: boolean }) => void
  setPerPage: (perPage: number) => void
}

function toIntInRange(raw: string | null, fallback: number, max = Number.MAX_SAFE_INTEGER): number {
  if (raw === null || !/^\d+$/.test(raw)) return fallback
  const n = Number(raw)
  return n >= 1 && n <= max ? n : fallback
}

/** Filters, sort, page and per_page live in the URL search params, one value per key. */
export function useListParams<K extends string>(config: ListParamsConfig<K>): ListParams<K> {
  const { filterKeys, defaultSort, allowedSorts, defaultPerPage = DEFAULT_PER_PAGE } = config
  const [searchParams] = useSearchParams()
  const updateSearchParams = useUpdateSearchParams()

  const filters = useMemo(() => {
    const result = {} as Filters<K>
    for (const key of filterKeys) result[key] = searchParams.get(key) ?? ''
    return result
  }, [filterKeys, searchParams])

  const rawSort = searchParams.get('sort')
  const sort = rawSort !== null && allowedSorts.includes(rawSort) ? rawSort : defaultSort
  const page = toIntInRange(searchParams.get('page'), 1)
  const perPage = toIntInRange(searchParams.get('per_page'), defaultPerPage, MAX_PER_PAGE)

  // Strip invalid or default values from the address bar (replace, not push).
  useEffect(() => {
    const normalize = (next: URLSearchParams) => {
      const fix = (key: string, value: string, omit: string) => {
        if (value === omit) next.delete(key)
        else next.set(key, value)
      }
      const nextSort = next.get('sort')
      fix('sort', nextSort !== null && allowedSorts.includes(nextSort) ? nextSort : defaultSort, defaultSort)
      fix('page', String(toIntInRange(next.get('page'), 1)), '1')
      fix('per_page', String(toIntInRange(next.get('per_page'), defaultPerPage, MAX_PER_PAGE)), String(defaultPerPage))
    }
    const normalized = new URLSearchParams(searchParams)
    normalize(normalized)
    if (normalized.toString() !== searchParams.toString()) updateSearchParams(normalize, { replace: true })
  }, [searchParams, updateSearchParams, allowedSorts, defaultSort, defaultPerPage])

  const apiParams = useMemo<QueryParams>(() => {
    const params: QueryParams = { sort, page, per_page: perPage }
    for (const key of filterKeys) if (filters[key] !== '') params[key] = filters[key]
    return params
  }, [filterKeys, filters, sort, page, perPage])

  const update = useCallback(
    (mutate: SearchParamsMutation, replace = false) => updateSearchParams(mutate, { replace }),
    [updateSearchParams],
  )

  const setOrDelete = (next: URLSearchParams, key: string, value: string, omit: string) => {
    if (value === '' || value === omit) next.delete(key)
    else next.set(key, value)
  }

  const setFilters = useCallback(
    (patch: Partial<Filters<K>>, options?: { replace?: boolean }) =>
      update((next) => {
        for (const [key, value] of Object.entries(patch) as [K, string | undefined][]) {
          setOrDelete(next, key, (value ?? '').trim(), '')
        }
        next.delete('page')
      }, options?.replace),
    [update],
  )

  const setSort = useCallback(
    (value: string) =>
      update((next) => {
        setOrDelete(next, 'sort', value, defaultSort)
        next.delete('page')
      }),
    [update, defaultSort],
  )

  const setPage = useCallback(
    (value: number, options?: { replace?: boolean }) =>
      update((next) => setOrDelete(next, 'page', String(value), '1'), options?.replace),
    [update],
  )

  const setPerPage = useCallback(
    (value: number) =>
      update((next) => {
        setOrDelete(next, 'per_page', String(value), String(defaultPerPage))
        next.delete('page')
      }),
    [update, defaultPerPage],
  )

  return { filters, sort, page, perPage, apiParams, setFilters, setSort, setPage, setPerPage }
}
