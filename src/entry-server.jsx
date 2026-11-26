// Pre-rendering entry (F16, DEC-027). Built with `vite build --ssr` and used only by
// scripts/build-release.mjs at release time; never shipped to visitors.
import { StrictMode } from 'react'
import { renderToString } from 'react-dom/server'
import { StaticRouter } from 'react-router-dom'
import App from './App'
import { StoreProvider } from './lib/store'
import { AuthProvider } from './lib/auth'
import { CompanyProvider } from './lib/company'
import { HeadContext } from './lib/usePageTitle'

// Every public address to pre-render. Compare and Saved are left out: they only show
// the visitor's own lists. Property pages are left out since F17: listings come from the
// database, and Laravel makes their search-engine pages in B14 (DEC-031). Listing sections
// render their loading state here and fill in in the browser.
// Keep in step with src/App.jsx and SpaController::PAGES.
// Insights, FAQ and the legal pages read their text from the database (F26a), so they aren't pre-built
// at release time: Laravel sends them with their content inside (SpaController::initialData).
export const PAGES = [
  '/', '/properties', '/services', '/about', '/contact', '/become-an-agent', '/newsletter/confirmed',
]

export function render(url) {
  const head = {}
  const collector = { set: (title, description) => { head.title = title; if (description) head.description = description } }
  const html = renderToString(
    <StrictMode>
      <HeadContext.Provider value={collector}>
        <StaticRouter location={url}>
          <CompanyProvider>
            <AuthProvider>
              <StoreProvider>
                <App />
              </StoreProvider>
            </AuthProvider>
          </CompanyProvider>
        </StaticRouter>
      </HeadContext.Provider>
    </StrictMode>
  )
  return { html, head }
}
