// Talks to the Laravel API (F17, DEC-025). Same domain, so no extra set-up; during
// development Vite forwards /api to the local Laravel server (vite.config.js).

export class ApiError extends Error {
  constructor(status, message, data = null) {
    super(message)
    this.status = status
    this.data = data
    this.errors = data?.errors ?? {} // Laravel validation errors, per field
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
    const data = await res.json().catch(() => null) // e.g. a "gone" listing sends similar ones (B14)
    // the API's plain-words message (B17, DEC-119); pages still decide by status (404, 410)
    throw new ApiError(res.status, data?.message || 'Something went wrong while loading. Please try again.', data)
  }
  return res.json()
}

// ---- Sending forms (F20) ----
// Laravel Sanctum's cookie sign-in: get the security cookie once, then send it back as
// the X-XSRF-TOKEN header with every form. No tokens are stored in the browser.
const xsrf = () => {
  const m = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/)
  return m ? decodeURIComponent(m[1]) : null
}

async function csrfCookie() {
  await fetch('/sanctum/csrf-cookie', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
}

/** POST/PUT JSON to /api<path>. Throws ApiError with `errors` for 422 answers. */
export async function apiSend(method, path, body = {}, retried = false) {
  return send(method, path, JSON.stringify(body), { 'Content-Type': 'application/json' }, retried)
}

/** POST a form with files (FormData), e.g. the agent application photo (F21). */
export async function apiSendForm(path, formData) {
  return send('POST', path, formData, {}, false)
}

async function send(method, path, body, extraHeaders, retried) {
  if (!xsrf()) await csrfCookie().catch(() => {})
  let res
  try {
    res = await fetch(`/api${path}`, {
      method,
      credentials: 'same-origin',
      headers: { Accept: 'application/json', ...extraHeaders, 'X-XSRF-TOKEN': xsrf() || '' },
      body,
    })
  } catch {
    throw new ApiError(0, 'We could not reach the server. Check your connection and try again.')
  }
  if (res.status === 419 && !retried) { // security cookie expired: get a new one and try once more
    await csrfCookie().catch(() => {})
    return send(method, path, body, extraHeaders, true)
  }
  const data = await res.json().catch(() => null)
  if (!res.ok) {
    const first = data?.errors ? Object.values(data.errors)[0]?.[0] : null
    throw new ApiError(res.status, first || data?.message || 'Something went wrong. Please try again.', data)
  }
  return data
}
