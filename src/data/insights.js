// Insights category icons and related service (F11; moved here in F26a when the articles moved to the
// database, DEC-111). Categories added in Admin > Lists get the default icon.
export const CATEGORY_META = {
  'Property Investment': { icon: 'trend', service: 'investment' },
  'Buying and Selling Guides': { icon: 'home', service: 'sales' },
  'Renting and Leasing': { icon: 'key', service: 'rentals' },
  'Property Management': { icon: 'clipboard', service: 'management' },
  'Tanzania Real Estate Market': { icon: 'building', service: 'investment' },
  'Property News and Updates': { icon: 'info', service: 'sales' },
  'Home and Lifestyle': { icon: 'sun', service: 'rentals' },
}

export const categoryMeta = (name) => CATEGORY_META[name] || { icon: 'file', service: 'sales' }
