import { createContext, useContext, useEffect, useMemo, useState } from 'react'
import { COMPANY as BUILT_IN } from '../data/company'
import { apiGet } from './api'

/*
  Company details from Super admin > Settings (F26b, DEC-113, DEC-115). The first draw uses the
  built-in details (the same as the pre-built pages), then the Settings values the moment the page
  is ready. Laravel puts them into every page (window.__MGR_DATA__['/settings?']), so normally no
  request is needed. If they can't be read, the built-in details stay.
*/
// eslint-disable-next-line react-refresh/only-export-components
export const CompanyContext = createContext(null)

const spaced = (digits) => '+' + digits.replace(/^(\d{3})(\d{3})(\d{3})(\d{3,})$/, '$1 $2 $3 $4')

/** /api/settings → the shape the pages already use (COMPANY in src/data/company.js). */
// eslint-disable-next-line react-refresh/only-export-components
export function fromSettings(c) {
  if (!c) return {}
  const parts = (c.address || '').split(',').map((x) => x.trim()).filter(Boolean)
  return {
    name: c.name, legalName: c.legal_name, tagline: c.tagline || BUILT_IN.tagline,
    phoneDisplay: c.phone, phoneHref: c.phone_href,
    whatsappNumber: c.whatsapp_number, whatsappDisplay: spaced(c.whatsapp_number || ''),
    email: c.email, legalEmail: c.legal_email,
    addressLine: c.address, address: parts.length > 2 ? [parts[0], parts[1], parts.slice(2).join(', ')] : parts,
    social: c.social || {},
  }
}

const withWa = (company) => ({
  COMPANY: company,
  waLink: (text) => `https://wa.me/${company.whatsappNumber}${text ? `?text=${encodeURIComponent(text)}` : ''}`,
})

export function CompanyProvider({ children }) {
  const [overrides, setOverrides] = useState(null)
  useEffect(() => {
    const embedded = window.__MGR_DATA__?.['/settings?']
    if (embedded) {
      setOverrides(fromSettings(embedded.company)) // eslint-disable-line react-hooks/set-state-in-effect
      return undefined
    }
    let live = true
    apiGet('/settings').then((d) => live && setOverrides(fromSettings(d.company))).catch(() => {})
    return () => { live = false }
  }, [])
  const value = useMemo(() => withWa({ ...BUILT_IN, social: {}, ...(overrides || {}) }), [overrides])
  return <CompanyContext.Provider value={value}>{children}</CompanyContext.Provider>
}

/** { COMPANY, waLink } with the current company details. */
// eslint-disable-next-line react-refresh/only-export-components
export function useCompany() {
  return useContext(CompanyContext) || withWa({ ...BUILT_IN, social: {} })
}
