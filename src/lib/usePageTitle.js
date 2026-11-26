import { useEffect } from 'react'
import { useLocation } from 'react-router-dom'
import { COMPANY } from '../data/company'

// Sets the browser tab title, meta description and canonical address for a page.
// The canonical tag tells search engines the real address of each page (F15).
export function usePageTitle(title, description) {
  const { pathname } = useLocation()
  useEffect(() => {
    document.title = title ? `${title} | ${COMPANY.name}` : `${COMPANY.name} | Buy. Sell. Invest.`
    const m = document.querySelector('meta[name="description"]')
    if (m && description) m.setAttribute('content', description)
    const c = document.querySelector('link[rel="canonical"]')
    if (c) c.setAttribute('href', COMPANY.website + (pathname === '/' ? '/' : pathname.replace(/\/+$/, '')))
  }, [title, description, pathname])
}
