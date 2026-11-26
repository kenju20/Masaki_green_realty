import { createContext, useContext } from 'react'

// Client sign-in state (F20). The provider is in auth.jsx.
export const AuthContext = createContext({ user: null, ready: false, setUser: () => {}, login: async () => {}, logout: async () => {} })
export const useAuth = () => useContext(AuthContext)
