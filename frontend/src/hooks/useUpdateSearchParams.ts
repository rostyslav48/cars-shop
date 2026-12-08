import { useCallback, useEffect, useRef } from 'react'
import { useSearchParams } from 'react-router'

export type SearchParamsMutation = (next: URLSearchParams) => void

interface Queue {
  mutations: SearchParamsMutation[]
  replace: boolean
}

/**
 * Writes to the URL search params so that no update is lost (B13): updates made in the same tick are
 * merged into one navigation, and each navigation builds on the previous one even before the router
 * has re-rendered with it. The merged navigation pushes unless every update in it asked to replace.
 */
export function useUpdateSearchParams() {
  const [searchParams, setSearchParams] = useSearchParams()
  const rendered = useRef(searchParams)
  const setRef = useRef(setSearchParams)
  // Query strings written but not rendered yet, oldest first.
  const written = useRef<string[]>([])
  const queue = useRef<Queue | null>(null)

  useEffect(() => {
    rendered.current = searchParams
    setRef.current = setSearchParams
    const seen = searchParams.toString()
    const index = written.current.indexOf(seen)
    // Our own write rendered: drop it and the older ones. Anything else (back/forward): start over.
    written.current = index === -1 ? [] : written.current.slice(index + 1)
  }, [searchParams, setSearchParams])

  return useCallback((mutate: SearchParamsMutation, options?: { replace?: boolean }) => {
    const replace = options?.replace ?? false
    if (queue.current) {
      queue.current.mutations.push(mutate)
      queue.current.replace &&= replace
      return
    }
    queue.current = { mutations: [mutate], replace }
    queueMicrotask(() => {
      const { mutations, replace: replaceAll } = queue.current!
      queue.current = null
      const latest = written.current.at(-1)
      const base = latest !== undefined ? latest : rendered.current.toString()
      const next = new URLSearchParams(base)
      for (const m of mutations) m(next)
      if (next.toString() === base) return
      written.current.push(next.toString())
      setRef.current(next, { replace: replaceAll })
    })
  }, [])
}
