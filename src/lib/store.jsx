import { useCallback, useEffect, useMemo, useState } from 'react'
import { StoreContext as Ctx } from './useStore'
import { useHydrated } from './useHydrated'

// Browser-only state: saved properties, comparison list, recently viewed.
// Stored in localStorage on this device only — no account or server involved.
const MAX_COMPARE = 4

function load(key, fallback) {
  try {
    const v = JSON.parse(localStorage.getItem(key))
    return Array.isArray(v) ? v : fallback
  } catch {
    return fallback
  }
}
function save(key, v) {
  try {
    localStorage.setItem(key, JSON.stringify(v))
  } catch {
    /* storage unavailable — state still works for this visit */
  }
}

// One saved list: what this device stored, until the visitor changes it.
function usePersistentList(key, hydrated) {
  const stored = useMemo(() => (hydrated ? load(key, []) : []), [key, hydrated])
  const [own, setOwn] = useState(null)
  useEffect(() => { if (own !== null) save(key, own) }, [key, own])
  // Changes only happen in the browser, so the current list is read from this device
  // (even if the change comes before the first read, e.g. "recently viewed" on load).
  const set = useCallback((u) => setOwn((prev) => (typeof u === 'function' ? u(prev ?? load(key, [])) : u)), [key])
  return [own ?? stored, set]
}

export function StoreProvider({ children }) {
  // Lists are read from this device right after the page appears, so the first draw
  // matches the pre-rendered page (F16). Nothing is written back until a list changes.
  const hydrated = useHydrated()
  const [saved, setSaved] = usePersistentList('mgr_saved', hydrated)
  const [compare, setCompare] = usePersistentList('mgr_compare', hydrated)
  const [recent, setRecent] = usePersistentList('mgr_recent', hydrated)
  const [toasts, setToasts] = useState([])

  const toast = useCallback((msg, tone = 'ok') => {
    const id = Math.random().toString(36).slice(2)
    setToasts((t) => [...t, { id, msg, tone }])
    setTimeout(() => setToasts((t) => t.filter((x) => x.id !== id)), 3200)
  }, [])

  const toggleSaved = useCallback(
    (ref) => {
      const on = saved.includes(ref)
      setSaved(on ? saved.filter((r) => r !== ref) : [ref, ...saved])
      toast(on ? 'Removed from saved properties' : 'Saved — find it under Saved')
    },
    [saved, setSaved, toast]
  )

  const toggleCompare = useCallback(
    (ref) => {
      if (compare.includes(ref)) {
        setCompare(compare.filter((r) => r !== ref))
        return toast('Removed from comparison')
      }
      if (compare.length >= MAX_COMPARE) return toast(`You can compare up to ${MAX_COMPARE} properties. Remove one first.`, 'warn')
      setCompare([...compare, ref])
      toast('Added to comparison')
    },
    [compare, setCompare, toast]
  )

  const clearCompare = useCallback(() => setCompare([]), [setCompare])
  const clearSaved = useCallback(() => setSaved([]), [setSaved])
  const addRecent = useCallback((ref) => setRecent((r) => [ref, ...r.filter((x) => x !== ref)].slice(0, 8)), [setRecent])

  const value = useMemo(
    () => ({ saved, compare, recent, toasts, toast, toggleSaved, toggleCompare, clearCompare, clearSaved, addRecent, MAX_COMPARE }),
    [saved, compare, recent, toasts, toast, toggleSaved, toggleCompare, clearCompare, clearSaved, addRecent]
  )
  return <Ctx.Provider value={value}>{children}</Ctx.Provider>
}
