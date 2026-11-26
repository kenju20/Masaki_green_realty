// Talks to the Laravel API (F17, DEC-025). Same domain, so no extra set-up; during
// development Vite forwards /api to the local Laravel server (vite.config.js).

export class ApiError extends Error {
  constructor(status, message) {
    super(message)
    this.status = status
  }
}

/** GET /api/<path> with optional query parameters; empty values are left out. */
export async function apiGet(path, params = {}) {
  const qs = new URLSearchParams()
  for (const [k, v] of Object.entries(params)) {
    if (v !== '' && v != null && !(Array.isArray(v) && !v.length)) qs.set(k, Array.isArray(v) ? v.join('|') : String(v))
  }
  const url = `/api${path}${qs.toString() ? `?${qs}` : ''}`
  let res
  try {
    res = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
  } catch {
    throw new ApiError(0, 'We could not reach the server. Check your connection and try again.')
  }
  if (!res.ok) {
    throw new ApiError(res.status, res.status === 404 ? 'Not found' : 'Something went wrong while loading. Please try again.')
  }
  return res.json()
}
