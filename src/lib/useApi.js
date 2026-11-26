import { useCallback, useEffect, useState } from 'react'
import { apiGet } from './api'
import { useHydrated } from './useHydrated'

/** Content Laravel put into the page it sent (F26a), keyed like useApi's requests: '/faq?', '/insights?per_page=50'. */
const embedded = () => (typeof window !== 'undefined' && window.__MGR_DATA__) || {}

/**
 * Loads /api<path> and keeps the result for that exact request (F17).
 * Returns { data, error, loading, reload }. Pass path = null to skip loading.
 * During pre-rendering (F16) nothing is fetched, so pages render their loading state.
 * Content Laravel embedded in the page (F26a) is used straight away after the page is taken over,
 * without a request; "Try again" always asks the server.
 */
export function useApi(path, params = {}) {
  const [attempt, setAttempt] = useState(0)
  const hydrated = useHydrated()
  const request = path == null ? null : `${path}?${new URLSearchParams(Object.entries(params).filter(([, v]) => v !== '' && v != null)).toString()}`
  const key = request == null ? null : `${request}#${attempt}`
  const [state, setState] = useState({ key: null, data: null, error: null })
  const preloaded = hydrated && attempt === 0 && request != null ? embedded()[request] : undefined

  useEffect(() => {
    // also checked here: effects of the take-over draw run before `hydrated` turns true
    if (key == null || (attempt === 0 && embedded()[request] !== undefined)) return undefined
    let live = true
    apiGet(path, params)
      .then((data) => live && setState({ key, data, error: null }))
      .catch((error) => live && setState({ key, data: null, error }))
    return () => { live = false }
    // the key holds the path, every parameter and the attempt; preloaded content needs no request
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [key])

  const reload = useCallback(() => setAttempt((n) => n + 1), [])
  if (preloaded !== undefined) return { data: preloaded, error: null, loading: false, reload }
  const current = state.key === key
  return { data: current ? state.data : null, error: current ? state.error : null, loading: key != null && !current, reload }
}
