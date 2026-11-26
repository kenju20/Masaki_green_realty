import { useRef, useState } from 'react'
import { useCompany } from '../lib/company'
import { Link } from 'react-router-dom'
import { ENQUIRY_TYPES } from '../data/company'
import { apiSend } from '../lib/api'
import { approxPrice, bedsText, formatPrice, location, priceTag, rentSuffix, sizeLabel, txLabel } from '../lib/format'
import { useStore } from '../lib/useStore'
import Icon from './Icon'
import PropertyImage from './PropertyImage'

/* ---------------- Property card ---------------- */
export function PropertyCard({ p, layout = 'grid' }) {
  const { saved, compare, toggleSaved, toggleCompare } = useStore()
  const isSaved = saved.includes(p.ref)
  const inCompare = compare.includes(p.ref)
  return (
    <article className={`pcard pcard-${layout}`}>
      <Link to={`/property/${p.slug}`} className="pcard-media" aria-label={`View ${p.title}`}>
        <PropertyImage img={p.gallery[0]} alt={`${p.title} in ${p.area}`} label={false} />
        <span className="pcard-badges">
          <span className={`badge badge-${p.tx}`}>{txLabel(p.tx)}</span>
          {p.featured && <span className="badge badge-feat"><Icon name="star" size={12} /> Featured</span>}
          {p.status === 'Reserved' && <span className="badge badge-reserved">Reserved</span>}
          {p.isNew && <span className="badge badge-new">New</span>}
        </span>
        {p.sample && <span className="pcard-sample">Sample listing</span>}
        {p.imageNote && <span className="pcard-sample">Artist’s impression</span>}
      </Link>
      <button className={`pcard-heart ${isSaved ? 'on' : ''}`} onClick={() => toggleSaved(p.ref)} aria-pressed={isSaved} aria-label={isSaved ? 'Remove from saved' : 'Save property'}>
        <Icon name="heart" size={18} />
      </button>
      <div className="pcard-body">
        <div className="pcard-top">
          <span className="pcard-cat">{p.category}</span>
          <span className="pcard-ref">{p.ref}</span>
        </div>
        <h3><Link to={`/property/${p.slug}`}>{p.title}</Link></h3>
        <p className="pcard-loc"><Icon name="pin" size={15} /> {location(p)}</p>
        <div className="pcard-price">
          <strong>{formatPrice(p)}</strong>{rentSuffix(p) && <small>{rentSuffix(p)}</small>}
          {priceTag(p) && <span className="neg">{priceTag(p)}</span>}
          {approxPrice(p) && <span className="approx">{approxPrice(p)}{p.approx && <>{rentSuffix(p)} <em>(approx.)</em></>}</span>}
        </div>
        <ul className="pcard-specs">
          {bedsText(p) && <li><Icon name="bed" size={16} /> {bedsText(p)}</li>}
          {p.baths != null && <li><Icon name="bath" size={16} /> {p.baths} {p.baths === 1 ? 'Bath' : 'Baths'}</li>}
          {sizeLabel(p) && <li><Icon name="ruler" size={16} /> {sizeLabel(p)}</li>}
          {!bedsText(p) && p.baths == null && !sizeLabel(p) && <li><Icon name="building" size={16} /> {p.category}</li>}
        </ul>
        <div className="pcard-foot">
          <button className={`compare-toggle ${inCompare ? 'on' : ''}`} onClick={() => toggleCompare(p.ref)} aria-pressed={inCompare}>
            <Icon name={inCompare ? 'check' : 'compare'} size={15} /> {inCompare ? 'In comparison' : 'Compare'}
          </button>
          <Link to={`/property/${p.slug}`} className="pcard-more">Details <Icon name="arrow" size={15} /></Link>
        </div>
      </div>
    </article>
  )
}

/* ---------------- Enquiry form (F23: sends to the backend, DEC-011, DEC-108) ---------------- */
const emailOk = (v) => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)
const phoneOk = (v) => /^\+?[0-9\s()-]{9,}$/.test(v)
const FIELDS = ['name', 'phone', 'email', 'type', 'message', 'consent']

export function EnquiryForm({ property, defaultType, defaultMessage = '', compact = false, title = 'Send an enquiry', source = 'contact_form' }) {
  const { COMPANY, waLink } = useCompany()
  const [f, setF] = useState({
    name: '', email: '', phone: '',
    type: defaultType || (property ? (property.tx === 'sale' ? 'Buying a property' : 'Renting a property') : 'General enquiry'),
    message: property ? `I am interested in ${property.title} (${property.ref}). Please send me more information.` : defaultMessage,
    consent: false, website: '',
  })
  const [errors, setErrors] = useState({})
  const [state, setState] = useState('idle') // idle | sending | done | failed
  const [problem, setProblem] = useState('') // why sending failed (failed state)
  const [formError, setFormError] = useState('') // a backend message that isn't about one field
  const formRef = useRef(null)
  const set = (k) => (e) => setF((x) => ({ ...x, [k]: e.target.type === 'checkbox' ? e.target.checked : e.target.value }))

  function validate() {
    const e = {}
    if (f.name.trim().length < 2) e.name = 'Please enter your full name.'
    if (!f.email.trim() && !f.phone.trim()) e.phone = 'Please give a phone number or email address.'
    if (f.email.trim() && !emailOk(f.email.trim())) e.email = 'Please enter a valid email address.'
    if (f.phone.trim() && !phoneOk(f.phone.trim())) e.phone = 'Please enter a valid phone number, e.g. +255 7XX XXX XXX.'
    if (f.message.trim().length < 10) e.message = 'Please add a short message (at least 10 characters).'
    if (!f.consent) e.consent = 'Please confirm you agree to be contacted about your enquiry.'
    return e
  }
  const focusFirstError = () => setTimeout(() => formRef.current?.querySelector('[aria-invalid="true"]')?.focus(), 0)

  async function send() {
    setState('sending')
    setFormError('')
    const body = {
      name: f.name.trim(), email: f.email.trim() || null, phone: f.phone.trim() || null,
      message: f.message.trim(), consent: f.consent, website: f.website,
      ...(property ? { property: property.ref } : { type: f.type, source }),
    }
    try {
      await apiSend('POST', '/enquiries', body)
      setState('done')
    } catch (e) {
      if (e.status === 422 && e.errors) {
        // the backend checks again; show its messages next to the right fields
        const fe = {}
        for (const k of FIELDS) if (e.errors[k]?.[0]) fe[k] = e.errors[k][0]
        setErrors(fe)
        const other = Object.keys(e.errors).find((k) => !FIELDS.includes(k))
        setFormError(other ? e.errors[other][0] : '')
        setState('idle')
        focusFirstError()
        return
      }
      setProblem(e.status === 429
        ? 'You have sent several enquiries in the last few minutes. Please wait a little and try again.'
        : 'Please check your internet connection and try again. Nothing you typed has been lost.')
      setState('failed')
    }
  }
  function submit(ev) {
    ev.preventDefault()
    const e = validate()
    setErrors(e)
    if (Object.keys(e).length) {
      focusFirstError()
      return
    }
    send()
  }
  const waText = `Hello Masaki Green Realty,\n\nName: ${f.name}\nPhone: ${f.phone || '-'}\nEmail: ${f.email || '-'}\nEnquiry: ${property ? `${property.title} (${property.ref})` : f.type}\n\n${f.message}`

  if (state === 'done') {
    return (
      <div className="form-card form-done" role="status">
        <div className="done-icon"><Icon name="check" size={28} /></div>
        <h3>Thank you, your enquiry has been received</h3>
        <p>Our team will contact you soon.{f.email.trim() && <> We've sent a confirmation to <strong>{f.email.trim()}</strong>.</>}</p>
        <p className="muted">Need us sooner? Call {COMPANY.phoneDisplay} or chat with us on WhatsApp.</p>
        <div className="btn-row">
          <a className="btn btn-outline" href={waLink(property ? `Hello Masaki Green Realty, I just sent an enquiry about ${property.title} (Ref ${property.ref}).` : 'Hello Masaki Green Realty, I just sent an enquiry on your website.')} target="_blank" rel="noopener noreferrer"><Icon name="whatsapp" /> WhatsApp us</a>
        </div>
      </div>
    )
  }

  if (state === 'failed') {
    return (
      <div className="form-card form-done form-failed" role="alert">
        <div className="done-icon warn"><Icon name="info" size={28} /></div>
        <h3>We couldn't send your enquiry</h3>
        <p>{problem}</p>
        <p className="muted">Or send it on WhatsApp instead: your details are filled in for you.</p>
        <div className="btn-row">
          <button className="btn btn-green" onClick={send}>Try again</button>
          <a className="btn btn-outline" href={waLink(waText)} target="_blank" rel="noopener noreferrer"><Icon name="whatsapp" /> Send on WhatsApp instead</a>
        </div>
        <button className="link-btn" onClick={() => setState('idle')}>Edit enquiry</button>
      </div>
    )
  }

  const err = (k) => errors[k] && <span className="field-err" id={`${k}-err`}>{errors[k]}</span>
  return (
    <form ref={formRef} className={`form-card ${compact ? 'compact' : ''}`} onSubmit={submit} noValidate>
      <h3>{title}</h3>
      {formError && <p className="form-error" role="alert">{formError}</p>}
      {property && <p className="form-about">Enquiring about <strong>{property.title}</strong> · Ref {property.ref}</p>}
      <div className="hp" aria-hidden="true"><label>Website<input tabIndex={-1} autoComplete="off" value={f.website} onChange={set('website')} /></label></div>
      <div className="field">
        <label htmlFor={`n-${property?.ref || 'g'}`}>Full name *</label>
        <input id={`n-${property?.ref || 'g'}`} value={f.name} onChange={set('name')} aria-invalid={!!errors.name} aria-describedby={errors.name ? 'name-err' : undefined} autoComplete="name" />
        {err('name')}
      </div>
      <div className="field-row">
        <div className="field">
          <label htmlFor={`p-${property?.ref || 'g'}`}>Phone</label>
          <input id={`p-${property?.ref || 'g'}`} type="tel" placeholder="+255 7XX XXX XXX" value={f.phone} onChange={set('phone')} aria-invalid={!!errors.phone} aria-describedby={errors.phone ? 'phone-err' : undefined} autoComplete="tel" />
          {err('phone')}
        </div>
        <div className="field">
          <label htmlFor={`e-${property?.ref || 'g'}`}>Email</label>
          <input id={`e-${property?.ref || 'g'}`} type="email" value={f.email} onChange={set('email')} aria-invalid={!!errors.email} aria-describedby={errors.email ? 'email-err' : undefined} autoComplete="email" />
          {err('email')}
        </div>
      </div>
      {!property && (
        <div className="field">
          <label htmlFor="etype">What is this about?</label>
          <select id="etype" value={f.type} onChange={set('type')} aria-invalid={!!errors.type}>{ENQUIRY_TYPES.map((t) => <option key={t}>{t}</option>)}</select>
          {err('type')}
        </div>
      )}
      <div className="field">
        <label htmlFor={`m-${property?.ref || 'g'}`}>Message *</label>
        <textarea id={`m-${property?.ref || 'g'}`} rows={compact ? 3 : 5} value={f.message} onChange={set('message')} aria-invalid={!!errors.message} aria-describedby={errors.message ? 'message-err' : undefined} />
        {err('message')}
      </div>
      <label className="check">
        <input type="checkbox" checked={f.consent} onChange={set('consent')} aria-invalid={!!errors.consent} />
        <span>I agree to be contacted about this enquiry and have read the <Link to="/privacy">Privacy Policy</Link>.</span>
      </label>
      {err('consent')}
      <button className="btn btn-green btn-block" type="submit" disabled={state === 'sending'}>
        {state === 'sending' ? <><span className="spinner" /> Sending…</> : 'Send enquiry'}
      </button>
      <p className="form-fine">Prefer to chat? <a href={waLink(property ? `Hello Masaki Green Realty, I'm interested in ${property.title} (Ref ${property.ref}).` : 'Hello Masaki Green Realty,')} target="_blank" rel="noopener noreferrer">WhatsApp us</a> or call {COMPANY.phoneDisplay}.</p>
    </form>
  )
}

/* ---------------- Newsletter (F24: double opt-in, DEC-052, DEC-109) ---------------- */
export function NewsletterForm({ dark }) {
  const [f, setF] = useState({ email: '', consent: false, website: '' })
  const [msg, setMsg] = useState(null)
  const [sending, setSending] = useState(false)
  const id = dark ? 'nl-f' : 'nl'
  const set = (k) => (e) => { setF((x) => ({ ...x, [k]: e.target.type === 'checkbox' ? e.target.checked : e.target.value })); setMsg(null) }
  async function submit(e) {
    e.preventDefault()
    if (!emailOk(f.email.trim())) return setMsg({ tone: 'err', text: 'Please enter a valid email address.' })
    if (!f.consent) return setMsg({ tone: 'err', text: 'Please tick the box to agree to receive our emails.' })
    setSending(true)
    try {
      const d = await apiSend('POST', '/newsletter', { email: f.email.trim(), consent: true, source: dark ? 'footer' : 'home', website: f.website })
      setMsg({ tone: 'ok', text: d.message })
      setF({ email: '', consent: false, website: '' })
    } catch (err) {
      setMsg({ tone: 'err', text: err.status === 429 ? 'You have tried several times in the last few minutes. Please wait a little and try again.' : err.status === 422 ? err.message : 'We couldn\'t sign you up just now. Please check your connection and try again.' })
    } finally {
      setSending(false)
    }
  }
  return (
    <form className={`newsletter ${dark ? 'dark' : ''}`} onSubmit={submit} noValidate>
      <div className="hp" aria-hidden="true"><label>Website<input tabIndex={-1} autoComplete="off" value={f.website} onChange={set('website')} /></label></div>
      <label htmlFor={id} className="sr-only">Email address</label>
      <div className="newsletter-row">
        <input id={id} type="email" placeholder="Your email address" value={f.email} onChange={set('email')} autoComplete="email" />
        <button className="btn btn-green" type="submit" disabled={sending}>{sending ? 'Sending…' : 'Subscribe'}</button>
      </div>
      <label className="check nl-consent">
        <input type="checkbox" checked={f.consent} onChange={set('consent')} />
        <span>I agree to receive news and property updates from Masaki Green Realty by email.</span>
      </label>
      {msg && <p className={`nl-msg ${msg.tone}`} role="status">{msg.text}</p>}
      <p className="nl-note">We'll email you a link to confirm. Unsubscribe at any time. See our <Link to="/privacy">Privacy Policy</Link>.</p>
    </form>
  )
}

/* ---------------- Accordion ---------------- */
export function Accordion({ items, idPrefix = 'faq' }) {
  const [open, setOpen] = useState(0)
  return (
    <div className="accordion">
      {items.map((it, i) => {
        const on = open === i
        return (
          <div key={i} className={`acc-item ${on ? 'open' : ''}`}>
            <h3>
              <button aria-expanded={on} aria-controls={`${idPrefix}-${i}`} id={`${idPrefix}-b-${i}`} onClick={() => setOpen(on ? -1 : i)}>
                {it.q}<Icon name="down" size={20} />
              </button>
            </h3>
            <div id={`${idPrefix}-${i}`} role="region" aria-labelledby={`${idPrefix}-b-${i}`} className="acc-panel" hidden={!on}>
              {it.blocks?.some((b) => b.list || b.h) ? it.blocks.map((b, k) => b.list ? <ul key={k}>{b.list.map((li, j) => <li key={j}>{li}</li>)}</ul> : <p key={k}>{b.p || b.h}</p>) : <p>{it.a}</p>}
            </div>
          </div>
        )
      })}
    </div>
  )
}

export function Empty({ icon = 'search', title, text, children }) {
  return (
    <div className="empty">
      <div className="empty-icon"><Icon name={icon} size={28} /></div>
      <h3>{title}</h3>
      {text && <p>{text}</p>}
      {children}
    </div>
  )
}
