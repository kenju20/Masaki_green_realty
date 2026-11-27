// Property categories shown on the home page (Requirements v1.1 §6.1).
// Listings themselves come from the database through the API (F17, B7); the old built-in
// listing data, including the sample (SMP-…) listings, was removed before launch (F25).
export const CATEGORIES = [
  { name: 'Residential', slug: 'residential', icon: 'home' },
  { name: 'Commercial', slug: 'commercial', icon: 'building' },
  { name: 'Land', slug: 'land', icon: 'map' },
  { name: 'Apartments', slug: 'apartments', icon: 'apartment' },
  { name: 'Luxury Properties', slug: 'luxury', icon: 'star' },
  { name: 'Offices', slug: 'offices', icon: 'briefcase' },
  { name: 'Retail Spaces', slug: 'retail', icon: 'store' },
  { name: 'Holiday Homes', slug: 'holiday', icon: 'sun' },
  { name: 'Industrial Properties', slug: 'industrial', icon: 'factory' },
]
