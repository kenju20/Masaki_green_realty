import { useCallback, useEffect, useState } from 'react'
import { apiGet } from './api'

/**
 * Loads /api<path> and keeps the result for that exact request (F17).
 * Returns { data, error, loading, reload }. Pass path = null to skip loading.
 * During pre-rendering (F16) nothing is fetched, so pages render their loading state.
 */
export function useApi(path, params = {}) {
  const [attempt, setAttempt] = useState(0)
  const key = path == null ? null : `${path}?${new URLSearchParams(Object.entries(params).filter(([, v]) => v !== '' && v != null)).toString()}#${attempt}`
  const [state, setState] = useState({ key: null, data: null, error: null })

  useEffect(() => {
    if (key == null) return undefined
    let live = true
    apiGet(path, params)
      .then((data) => live && setState({ key, data, error: null }))
      .catch((error) => live && setState({ key, data: null, error }))
    return () => { live = false }
    // the key holds the path and every parameter
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [key])

  const reload = useCallback(() => setAttempt((n) => n + 1), [])
  const current = state.key === key
  return { data: current ? state.data : null, error: current ? state.error : null, loading: key != null && !current, reload }
}
