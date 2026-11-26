// Content from the backend (F26a, DEC-111, DEC-112) in the shape the pages already use.

/** An Insights article from /api/insights → the page's article object. */
export function toArticle(a) {
  return {
    slug: a.slug,
    title: a.title,
    category: a.category?.name || 'Insights',
    categorySlug: a.category?.slug || null,
    date: a.date,
    readMins: a.readMins,
    tags: a.tags || [],
    summary: a.summary || '',
    body: a.body || [],
    cover: a.cover, // null: the branded cover (DEC-079)
    seo: a.seo || {},
  }
}
