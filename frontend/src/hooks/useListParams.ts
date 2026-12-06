import { useCallback, useEffect, useMemo } from 'react'
import { useSearchParams } from 'react-router'
import type { QueryParams } from '../api/client'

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
  /** Changing any filter resets the page to 1. */
  setFilters: (patch: Partial<Filters<K>>, options?: { replace?: boolean }) => void
  setSort: (sort: string) => void
  setPage: (page: number) => void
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
  const [searchParams, setSearchParams] = useSearchParams()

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
    const next = new URLSearchParams(searchParams)
    const fix = (key: string, value: string, omit: string) => {
      if (value === omit) next.delete(key)
      else next.set(key, value)
    }
    fix('sort', sort, defaultSort)
    fix('page', String(page), '1')
    fix('per_page', String(perPage), String(defaultPerPage))
    if (next.toString() !== searchParams.toString()) setSearchParams(next, { replace: true })
  }, [searchParams, setSearchParams, sort, page, perPage, defaultSort, defaultPerPage])

  const apiParams = useMemo<QueryParams>(() => {
    const params: QueryParams = { sort, page, per_page: perPage }
    for (const key of filterKeys) if (filters[key] !== '') params[key] = filters[key]
    return params
  }, [filterKeys, filters, sort, page, perPage])

  const update = useCallback(
    (mutate: (next: URLSearchParams) => void, replace = false) => {
      setSearchParams(
        (current) => {
          const next = new URLSearchParams(current)
          mutate(next)
          return next
        },
        { replace },
      )
    },
    [setSearchParams],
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
    (value: number) => update((next) => setOrDelete(next, 'page', String(value), '1')),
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
