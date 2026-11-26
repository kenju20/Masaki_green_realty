import { useEffect } from 'react'
import { Route, Routes, useLocation } from 'react-router-dom'
import { CompareTray, Footer, FloatingWhatsApp, Header, Toasts } from './components/Layout'
import Home from './pages/Home'
import Properties from './pages/Properties'
import PropertyDetail from './pages/PropertyDetail'
import Compare, { Saved } from './pages/Compare'
import { About, Article, Contact, FAQ, Insights, Legal, NotFound, Services } from './pages/Pages'
import { AccountHome, ForgotPassword, Login, Register, ResetPassword } from './pages/Account'
import BecomeAgent, { UpdateAgentApplication } from './pages/BecomeAgent'
import { NewsletterConfirmed, NewsletterUnsubscribe } from './pages/Newsletter'

function ScrollManager() {
  const { pathname, hash } = useLocation()
  useEffect(() => {
    if (hash) {
      const id = decodeURIComponent(hash.slice(1))
      const t = setTimeout(() => document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' }), 60)
      return () => clearTimeout(t)
    }
    window.scrollTo({ top: 0, behavior: 'instant' })
  }, [pathname, hash])
  return null
}

export default function App() {
  return (
    <>
      <a href="#main" className="skip" onClick={(e) => { e.preventDefault(); document.getElementById('main')?.focus() }}>Skip to content</a>
      <ScrollManager />
      <Header />
      <main id="main" tabIndex={-1}>
        <Routes>
          <Route path="/" element={<Home />} />
          <Route path="/properties" element={<Properties />} />
          <Route path="/property/:slug" element={<PropertyDetail />} />
          <Route path="/compare" element={<Compare />} />
          <Route path="/saved" element={<Saved />} />
          <Route path="/services" element={<Services />} />
          <Route path="/about" element={<About />} />
          <Route path="/insights" element={<Insights />} />
          <Route path="/insights/:slug" element={<Article />} />
          <Route path="/faq" element={<FAQ />} />
          <Route path="/contact" element={<Contact />} />
          <Route path="/privacy" element={<Legal page="privacy" />} />
          <Route path="/terms" element={<Legal page="terms" />} />
          <Route path="/cookies" element={<Legal page="cookies" />} />
          <Route path="/account" element={<AccountHome />} />
          <Route path="/account/login" element={<Login />} />
          <Route path="/account/register" element={<Register />} />
          <Route path="/account/forgot-password" element={<ForgotPassword />} />
          <Route path="/account/reset-password" element={<ResetPassword />} />
          <Route path="/become-an-agent" element={<BecomeAgent />} />
          <Route path="/become-an-agent/update/:id" element={<UpdateAgentApplication />} />
          <Route path="/newsletter/confirmed" element={<NewsletterConfirmed />} />
          <Route path="/newsletter/unsubscribe" element={<NewsletterUnsubscribe />} />
          <Route path="*" element={<NotFound />} />
        </Routes>
      </main>
      <Footer />
      <CompareTray />
      <FloatingWhatsApp />
      <Toasts />
    </>
  )
}
