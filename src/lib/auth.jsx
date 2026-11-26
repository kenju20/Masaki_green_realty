import { useCallback, useEffect, useMemo, useState } from 'react'
import { apiGet, apiSend } from './api'
import { AuthContext } from './useAuth'

/*
  Client sign-in state (F20, DEC-033, DEC-083). The session lives in Laravel's secure
  cookie; the browser only keeps who is signed in, loaded from /api/auth/session after
  the page appears (so pre-rendered pages stay the same for everyone).
*/

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  const [ready, setReady] = useState(false)

  useEffect(() => {
    let live = true
    apiGet('/auth/session')
      .then((d) => { if (live) { setUser(d.user); setReady(true) } })
      .catch(() => { if (live) setReady(true) })
    return () => { live = false }
  }, [])

  const login = useCallback(async (email, password, remember) => {
    const d = await apiSend('POST', '/auth/login', { email, password, remember })
    setUser(d.user)
    return d.user
  }, [])

  const logout = useCallback(async () => {
    await apiSend('POST', '/auth/logout').catch(() => {})
    setUser(null)
  }, [])

  const value = useMemo(() => ({ user, ready, setUser, login, logout }), [user, ready, login, logout])
  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}
