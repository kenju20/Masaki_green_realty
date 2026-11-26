import { createContext, useContext } from 'react'

// Shared browser-only store (saved, compare, recently viewed). The provider is in store.jsx.
export const StoreContext = createContext(null)
export const useStore = () => useContext(StoreContext)
