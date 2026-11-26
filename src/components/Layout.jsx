import { useEffect, useState } from 'react'
import { useCompany } from '../lib/company'
import { Link, NavLink, useLocation } from 'react-router-dom'
import { useAuth } from '../lib/useAuth'
import logoColor from '../assets/brand/masaki-logo-full-color-180w.webp'
import logoColor2x from '../assets/brand/masaki-logo-full-color-360w.webp'
import logoWhite from '../assets/brand/masaki-logo-full-white-180w.webp'
import logoWhite2x from '../assets/brand/masaki-logo-full-white-360w.webp'
import { SERVICE_LINKS, SOCIAL } from '../data/company'
import { useStore } from '../lib/useStore'
import Icon from './Icon'
import Newsletter from './Newsletter'

// Worked out once when the site loads (used in the footer)
const YEAR = new Date().getFullYear()

const NAV = [
  ['/', 'Home'],
  ['/properties', 'Properties'],
  ['/services', 'Services'],
  ['/about', 'About Us'],
  ['/insights', 'Insights'],
  ['/faq', 'FAQ'],
  ['/contact', 'Contact'],
]

// The preview banner (DemoBar) was removed in F17: listings now come from the database.

export function Header() {
  const { COMPANY, waLink } = useCompany()
  const { saved, compare } = useStore()
  const { user } = useAuth()
  const [scrolled, setScrolled] = useState(false)
  const loc = useLocation()
  // The menu remembers the page it was opened on, so it closes by itself when the page changes
  const [menuPath, setMenuPath] = useState(null)
  const menu = menuPath === loc.pathname
  const setMenu = (open) => setMenuPath((cur) => ((typeof open === 'function' ? open(cur === loc.pathname) : open) ? loc.pathname : null))
  useEffect(() => {
    const on = () => setScrolled(window.scrollY > 8)
    on(); window.addEventListener('scroll', on, { passive: true })
    return () => window.removeEventListener('scroll', on)
  }, [])
  useEffect(() => { document.body.style.overflow = menu ? 'hidden' : '' }, [menu])

  return (
    <>
      <div className="topbar">
        <div className="container topbar-in">
          <span><Icon name="pin" size={15} /> {COMPANY.addressLine}</span>
          <span className="topbar-r">
            <a href={COMPANY.phoneHref}><Icon name="phone" size={15} /> {COMPANY.phoneDisplay}</a>
            <a href={`mailto:${COMPANY.email}`} className="hide-md"><Icon name="mail" size={15} /> {COMPANY.email}</a>
          </span>
        </div>
      </div>
      <header className={`header ${scrolled ? 'is-scrolled' : ''}`}>
        <div className="container header-in">
          <Link to="/" className="brand" aria-label="Masaki Green Realty — home">
            <img src={logoColor} srcSet={`${logoColor} 1x, ${logoColor2x} 2x`} alt="Masaki Green Realty" width="180" height="114" />
          </Link>
          <nav className={`nav ${menu ? 'open' : ''}`} aria-label="Main">
            <button className="icon-btn nav-close" onClick={() => setMenu(false)} aria-label="Close menu"><Icon name="x" /></button>
            {NAV.map(([to, label]) => (
              <NavLink key={to} to={to} end={to === '/'} className={({ isActive }) => (isActive ? 'active' : '')}>{label}</NavLink>
            ))}
            <NavLink to={user ? '/account' : '/account/login'} className={({ isActive }) => `nav-account ${isActive ? 'active' : ''}`}>{user ? 'My account' : 'Sign in'}</NavLink>
            <div className="nav-mobile-extra">
              <a className="btn btn-green btn-block" href={waLink('Hello Masaki Green Realty, I have a property enquiry.')} target="_blank" rel="noopener noreferrer"><Icon name="whatsapp" /> WhatsApp us</a>
              <a className="btn btn-outline btn-block" href={COMPANY.phoneHref}><Icon name="phone" /> {COMPANY.phoneDisplay}</a>
            </div>
          </nav>
          <div className="header-actions">
            <Link to="/saved" className="icon-btn" aria-label={`Saved properties (${saved.length})`} title="Saved properties">
              <Icon name="heart" />{saved.length > 0 && <span className="count">{saved.length}</span>}
            </Link>
            <Link to="/compare" className="icon-btn" aria-label={`Compare properties (${compare.length})`} title="Compare">
              <Icon name="compare" />{compare.length > 0 && <span className="count">{compare.length}</span>}
            </Link>
            {/* Client account (F20): "Sign in", or "My account" when signed in */}
            <Link to={user ? '/account' : '/account/login'} className={`icon-btn ${user ? 'signed-in' : ''}`} aria-label={user ? `My account (${user.name})` : 'Sign in'} title={user ? 'My account' : 'Sign in'}>
              <Icon name="user" />{user && <span className="dot" aria-hidden="true" />}
            </Link>
            <Link to="/contact" className="btn btn-green btn-sm hide-sm">Enquire</Link>
            <button className="icon-btn burger" aria-label={menu ? 'Close menu' : 'Open menu'} aria-expanded={menu} onClick={() => setMenu((m) => !m)}>
              <Icon name={menu ? 'x' : 'menu'} />
            </button>
          </div>
        </div>
      </header>
      {menu && <div className="nav-scrim" onClick={() => setMenu(false)} />}
    </>
  )
}

export function Footer() {
  const { COMPANY, waLink } = useCompany()
  return (
    <footer className="footer">
      <div className="container">
        <div className="footer-news">
          <div>
            <h3>Property insights in your inbox</h3>
            <p>Occasional guides and updates from Masaki Green Realty.</p>
          </div>
          <Newsletter dark />
        </div>
        <div className="footer-grid">
          <div className="footer-brand">
            <Link to="/" className="footer-logo"><img src={logoWhite} srcSet={`${logoWhite} 1x, ${logoWhite2x} 2x`} alt="Masaki Green Realty" width="180" height="114" loading="lazy" /></Link>
            <p>{COMPANY.promise} Property sales, rentals, management and investment advisory, from Masaki, Dar es Salaam, serving clients across Tanzania.</p>
            {/* Only networks with a page address in Super admin > Settings (DEC-113, F26b) */}
            {SOCIAL.some((s) => COMPANY.social?.[s.key]) && (
              <ul className="footer-social" aria-label="Social media">
                {SOCIAL.filter((s) => COMPANY.social?.[s.key]).map((s) => (
                  <li key={s.key}><a href={COMPANY.social[s.key]} target="_blank" rel="noopener noreferrer" aria-label={`${COMPANY.name} on ${s.name}`}><Icon name={s.icon} size={18} /></a></li>
                ))}
              </ul>
            )}
          </div>
          <div>
            <h4>Company</h4>
            <ul>
              <li><Link to="/about">About Us</Link></li>
              {SERVICE_LINKS.map((s) => <li key={s.slug}><Link to={`/services#${s.slug}`}>{s.name}</Link></li>)}
              <li><Link to="/insights">Insights</Link></li>
              <li><Link to="/faq">FAQ</Link></li>
              <li><Link to="/contact">Contact</Link></li>
              <li><Link to="/become-an-agent">Become an agent</Link></li>
            </ul>
          </div>
          <div>
            <h4>Contact</h4>
            <ul className="footer-contact">
              <li><Icon name="pin" size={16} /><span>{COMPANY.address.join(', ')}</span></li>
              <li><Icon name="phone" size={16} /><a href={COMPANY.phoneHref}>{COMPANY.phoneDisplay}</a></li>
              <li><Icon name="whatsapp" size={16} /><a href={waLink()} target="_blank" rel="noopener noreferrer">WhatsApp {COMPANY.whatsappDisplay}</a></li>
              <li><Icon name="mail" size={16} /><a href={`mailto:${COMPANY.email}`}>{COMPANY.email}</a></li>
            </ul>
          </div>
        </div>
        <div className="footer-bottom">
          <span>© {YEAR} {COMPANY.name}. All rights reserved.</span>
          <span className="footer-legal">
            <Link to="/privacy">Privacy Policy</Link>
            <Link to="/terms">Terms &amp; Conditions</Link>
            <Link to="/cookies">Cookies</Link>
          </span>
        </div>
      </div>
    </footer>
  )
}

export function FloatingWhatsApp() {
  const { waLink } = useCompany()
  return (
    <a className="wa-float" href={waLink('Hello Masaki Green Realty, I have a property enquiry.')} target="_blank" rel="noopener noreferrer" aria-label="Chat with us on WhatsApp">
      <Icon name="whatsapp" size={28} />
    </a>
  )
}

export function Toasts() {
  const { toasts } = useStore()
  return (
    <div className="toasts" role="status" aria-live="polite">
      {toasts.map((t) => <div key={t.id} className={`toast toast-${t.tone}`}><Icon name={t.tone === 'warn' ? 'info' : 'check'} size={18} />{t.msg}</div>)}
    </div>
  )
}

export function CompareTray() {
  const { compare, toggleCompare, clearCompare } = useStore()
  const loc = useLocation()
  if (!compare.length || loc.pathname === '/compare') return null
  return (
    <div className="compare-tray">
      <div className="container compare-tray-in">
        <span><Icon name="compare" size={18} /> <strong>{compare.length}</strong> of 4 selected for comparison</span>
        <div className="compare-chips">
          {compare.map((r) => (
            <button key={r} className="chip-x" onClick={() => toggleCompare(r)} aria-label={`Remove ${r}`}>{r} <Icon name="x" size={14} /></button>
          ))}
        </div>
        <div className="compare-tray-actions">
          <button className="btn btn-ghost-light btn-sm" onClick={clearCompare}>Clear</button>
          <Link to="/compare" className="btn btn-green btn-sm">Compare now</Link>
        </div>
      </div>
    </div>
  )
}

export function Breadcrumbs({ items }) {
  return (
    <nav className="crumbs" aria-label="Breadcrumb">
      <ol>
        {items.map(([label, to], i) => (
          <li key={i}>{to && i < items.length - 1 ? <Link to={to}>{label}</Link> : <span aria-current="page">{label}</span>}</li>
        ))}
      </ol>
    </nav>
  )
}

export function PageHero({ eyebrow, title, text, crumbs }) {
  return (
    <section className="page-hero">
      <div className="container">
        {crumbs && <Breadcrumbs items={crumbs} />}
        {eyebrow && <span className="eyebrow eyebrow-light">{eyebrow}</span>}
        <h1>{title}</h1>
        {text && <p>{text}</p>}
      </div>
    </section>
  )
}

export function SectionHead({ eyebrow, title, text, center, action }) {
  return (
    <div className={`section-head ${center ? 'center' : ''} ${action ? 'with-action' : ''}`}>
      <div>
        {eyebrow && <span className="eyebrow">{eyebrow}</span>}
        <h2>{title}</h2>
        {text && <p>{text}</p>}
      </div>
      {action}
    </div>
  )
}
