import { isNew } from './format'

/*
  Turns a listing from the API (B7) into the shape the site's components already use,
  so the pages keep their look (F17). The API's price, currency and display option are
  kept as entered; "approx" is passed on for F19.
*/
const STATUS = { available: 'Available', reserved: 'Reserved', sold: 'Sold', rented: 'Rented', unavailable: 'Unavailable' }

export function toListing(c) {
  // detail: every photo; card: up to 10 photos, cover first, for the card carousel (B22, DEC-125)
  const images = c.images ?? c.photos ?? (c.cover ? [c.cover] : [])
  const captions = [...new Set(images.map((i) => i.caption).filter(Boolean))]
  const added = (c.published_at || '').slice(0, 10)
  const code = c.price?.display?.code
  return {
    ref: c.reference,
    slug: c.slug,
    title: c.title,
    locale: c.locale ?? 'en', // language of the text (B9); the brochure uses the same
    category: c.category?.name,
    categorySlug: c.category?.slug,
    tx: c.transaction,
    region: c.location?.region,
    city: c.location?.city,
    area: c.location?.area,
    price: c.price?.on_request ? null : c.price?.amount,
    currency: c.price?.currency,
    rentTerm: c.rent_term,
    priceDisplay: c.price?.on_request ? 'request' : code === 'from' ? 'from' : 'exact',
    priceLabel: c.price?.display?.label,
    priceCode: code ?? null,
    negotiable: code === 'negotiable' || code === 'slightly_negotiable',
    approx: c.price?.approx ?? null,
    beds: c.bedrooms,
    baths: c.bathrooms,
    size: c.size_m2,
    land: c.land_m2,
    floors: c.floors ?? null,
    status: STATUS[c.availability] ?? c.availability,
    available: c.available,
    featured: !!c.featured,
    added,
    isNew: added ? isNew(added) : false,
    short: c.short_description || '',
    description: (c.description || '').split(/\n\s*\n/).map((s) => s.trim()).filter(Boolean),
    highlights: c.highlights ?? [],
    amenities: (c.amenities ?? []).map((a) => (typeof a === 'string' ? a : a.name)),
    // a listing without photos shows the drawn illustration, as before
    gallery: images.length ? images : ['house'],
    photoCount: c.photo_count ?? images.length,
    // one caption shared by every photo (e.g. developer renders) is shown under the gallery
    imageNote: images.length > 1 && captions.length === 1 && images.every((i) => i.caption === captions[0]) ? captions[0] : null,
    videos: c.videos ?? [],
    agent: c.agent ?? null,
  }
}
