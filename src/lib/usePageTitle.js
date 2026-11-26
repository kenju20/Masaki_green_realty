import { createContext, useContext, useEffect } from 'react'
import { useLocation } from 'react-router-dom'
import { COMPANY } from '../data/company'
import { useCompany } from './company'

// While pages are pre-rendered at build time (F16), this collects each page's
// title and description so they can be written into the finished page's <head>.
// Its value is { set(title, description) }, provided by src/entry-server.jsx.
export const HeadContext = createContext(null)

// The company name follows Settings (F26b); the web address stays the built-in one.
export const pageTitle = (title, name = COMPANY.name) => (title ? `${title} | ${name}` : `${name} | Buy. Sell. Invest.`)
export const canonicalUrl = (pathname) => COMPANY.website + (pathname === '/' ? '/' : pathname.replace(/\/+$/, ''))

// Sets the browser tab title, meta description and canonical address for a page.
// The canonical tag tells search engines the real address of each page (F15).
export function usePageTitle(title, description) {
  const { pathname } = useLocation()
  const head = useContext(HeadContext)
  const { COMPANY: company } = useCompany()
  head?.set(pageTitle(title), description)
  useEffect(() => {
    document.title = pageTitle(title, company.name)
    const m = document.querySelector('meta[name="description"]')
    if (m && description) m.setAttribute('content', description)
    const c = document.querySelector('link[rel="canonical"]')
    if (c) c.setAttribute('href', canonicalUrl(pathname))
  }, [title, description, pathname, company.name])
}

// Keeps a page out of search engines while it is open (account pages, F20).
export function useNoIndex() {
  useEffect(() => {
    const m = document.querySelector('meta[name="robots"]')
    if (!m) return undefined
    const before = m.getAttribute('content')
    m.setAttribute('content', 'noindex, nofollow')
    return () => m.setAttribute('content', before)
  }, [])
}
