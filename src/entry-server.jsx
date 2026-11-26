// Pre-rendering entry (F16, DEC-027). Built with `vite build --ssr` and used only by
// scripts/build-release.mjs at release time; never shipped to visitors.
import { StrictMode } from 'react'
import { renderToString } from 'react-dom/server'
import { StaticRouter } from 'react-router-dom'
import App from './App'
import { StoreProvider } from './lib/store'
import { AuthProvider } from './lib/auth'
import { HeadContext } from './lib/usePageTitle'
import { PUBLISHED } from './data/articles'

// Every public address to pre-render. Compare and Saved are left out: they only show
// the visitor's own lists. Property pages are left out since F17: listings come from the
// database, and Laravel makes their search-engine pages in B14 (DEC-031). Listing sections
// render their loading state here and fill in in the browser.
// Keep in step with src/App.jsx and SpaController::PAGES.
export const PAGES = [
  '/', '/properties', '/services', '/about', '/insights', '/faq', '/contact',
  '/privacy', '/terms', '/cookies', '/become-an-agent', '/newsletter/confirmed',
  ...PUBLISHED.map((a) => `/insights/${a.slug}`),
]

export function render(url) {
  const head = {}
  const collector = { set: (title, description) => { head.title = title; if (description) head.description = description } }
  const html = renderToString(
    <StrictMode>
      <HeadContext.Provider value={collector}>
        <StaticRouter location={url}>
          <AuthProvider>
            <StoreProvider>
              <App />
            </StoreProvider>
          </AuthProvider>
        </StaticRouter>
      </HeadContext.Provider>
    </StrictMode>
  )
  return { html, head }
}
