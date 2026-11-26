// Formatting helpers. Prices are shown as listed (DEC-050). An approx. converted price
// is planned in F19, pending the lawyer's advice on currency (DEC-075).

export function formatPrice(p, { short = false } = {}) {
  if (p.priceDisplay === 'request' || p.price == null) return 'Price on request'
  const amount = short ? compact(p.price) : p.price.toLocaleString('en-US')
  return `${p.priceDisplay === 'from' ? 'From ' : ''}${p.currency} ${amount}`
}

export function rentSuffix(p) {
  if (p.tx !== 'rent' || p.priceDisplay === 'request') return ''
  return p.rentTerm === 'year' ? ' / year' : ' / month'
}

function compact(n) {
  if (n >= 1e9) return `${+(n / 1e9).toFixed(2)}B`
  if (n >= 1e6) return `${+(n / 1e6).toFixed(1)}M`
  if (n >= 1e3) return `${+(n / 1e3).toFixed(0)}K`
  return String(n)
}

export const txLabel = (tx) => (tx === 'sale' ? 'For Sale' : 'For Rent')
export const location = (p) => `${p.area}, ${p.city === p.area ? p.region : p.city}`
export const fullLocation = (p) => [p.area, p.city, p.region].filter((v, i, a) => a.indexOf(v) === i).join(', ') + ', Tanzania'

export function sizeLabel(p) {
  if (p.sizeText) return p.sizeText
  if (p.size) return `${p.size.toLocaleString('en-US')} m²`
  if (p.land) return p.land >= 10000 ? `${+(p.land / 10000).toFixed(2)} ha` : `${p.land.toLocaleString('en-US')} m² plot`
  return null
}

export const bedsText = (p) => p.bedsLabel || (p.beds != null ? `${p.beds} ${p.beds === 1 ? 'Bed' : 'Beds'}` : null)

export const fmtDate = (iso) =>
  new Date(iso + 'T00:00:00').toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' })

export const isNew = (iso, days = 10) => (Date.now() - new Date(iso + 'T00:00:00').getTime()) / 864e5 <= days
