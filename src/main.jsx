import { StrictMode } from 'react'
import { createRoot, hydrateRoot } from 'react-dom/client'
import { BrowserRouter } from 'react-router-dom'
import App from './App'
import { StoreProvider } from './lib/store'
import { AuthProvider } from './lib/auth'
import { CompanyProvider } from './lib/company'
import './styles.css'

// Normal page addresses (e.g. /properties), DEC-047. The Laravel app serves this
// React site for every public address, so pages open directly and on refresh (F15).
const app = (
  <StrictMode>
    <BrowserRouter>
      <CompanyProvider>
        <AuthProvider>
          <StoreProvider>
            <App />
          </StoreProvider>
        </AuthProvider>
      </CompanyProvider>
    </BrowserRouter>
  </StrictMode>
)

const root = document.getElementById('root')
if (root.dataset.server === 'seo') {
  // Laravel's readable version of a database page for search engines (B14): drawn fresh by React.
  root.replaceChildren()
  delete root.dataset.server
  createRoot(root).render(app)
} else if (root.hasChildNodes()) {
  // A pre-rendered page (F16): take over the finished HTML instead of drawing it again.
  // If it ever differs from what the browser would draw (e.g. a "New" badge that expired
  // since the release was built), React quietly draws the page fresh, the same as
  // without pre-rendering; that expected case is not reported as an error.
  hydrateRoot(root, app, {
    onRecoverableError: (error) => {
      if (!/hydrat|#41[89]|#42[2-5]/i.test(String(error?.message))) console.error(error)
    },
  })
} else {
  createRoot(root).render(app)
}
