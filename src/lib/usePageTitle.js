import { useEffect } from 'react'
import { COMPANY } from '../data/company'

// Sets the browser tab title and meta description for a page.
export function usePageTitle(title, description) {
  useEffect(() => {
    document.title = title ? `${title} | ${COMPANY.name}` : `${COMPANY.name} | Buy. Sell. Invest.`
    const m = document.querySelector('meta[name="description"]')
    if (m && description) m.setAttribute('content', description)
  }, [title, description])
}
