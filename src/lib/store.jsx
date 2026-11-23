import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react'

// Browser-only state: saved properties, comparison list, recently viewed.
// Stored in localStorage on this device only — no account or server involved.
const Ctx = createContext(null)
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

export function StoreProvider({ children }) {
  const [saved, setSaved] = useState(() => load('mgr_saved', []))
  const [compare, setCompare] = useState(() => load('mgr_compare', []))
  const [recent, setRecent] = useState(() => load('mgr_recent', []))
  const [toasts, setToasts] = useState([])

  useEffect(() => save('mgr_saved', saved), [saved])
  useEffect(() => save('mgr_compare', compare), [compare])
  useEffect(() => save('mgr_recent', recent), [recent])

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
    [saved, toast]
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
    [compare, toast]
  )

  const clearCompare = useCallback(() => setCompare([]), [])
  const clearSaved = useCallback(() => setSaved([]), [])
  const addRecent = useCallback((ref) => setRecent((r) => [ref, ...r.filter((x) => x !== ref)].slice(0, 8)), [])

  const value = useMemo(
    () => ({ saved, compare, recent, toasts, toast, toggleSaved, toggleCompare, clearCompare, clearSaved, addRecent, MAX_COMPARE }),
    [saved, compare, recent, toasts, toast, toggleSaved, toggleCompare, clearCompare, clearSaved, addRecent]
  )
  return <Ctx.Provider value={value}>{children}</Ctx.Provider>
}

export const useStore = () => useContext(Ctx)
