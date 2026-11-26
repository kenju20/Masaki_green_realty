import { useSyncExternalStore } from 'react'

const noSubscribe = () => () => {}

// false while a pre-rendered page is being taken over (and during pre-rendering),
// true afterwards. Lets browser-only values (this device's saved lists) appear right
// after the page loads without changing the first draw (F16).
export const useHydrated = () => useSyncExternalStore(noSubscribe, () => true, () => false)
