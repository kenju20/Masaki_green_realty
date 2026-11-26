import { useState } from 'react'
import { useCompany } from '../lib/company'
import { Link, useParams, useSearchParams } from 'react-router-dom'
import Icon from '../components/Icon'
import { PageHero } from '../components/Layout'
import { apiSendForm } from '../lib/api'
import { useApi } from '../lib/useApi'
import { useNoIndex, usePageTitle } from '../lib/usePageTitle'

/*
  Become an agent (F21, DEC-014, DEC-041): basic details only, no ID or licence documents.
  Applicants agree to the website Terms and Privacy Policy (DEC-102). Every agent is
  approved by an admin (B4). "More info needed" opens the private update page (DEC-087).
*/
const MAX_PHOTO = 5 * 1024 * 1024
const PHOTO_TYPES = ['image/jpeg', 'image/png', 'image/webp']

function AgentForm({ initial, submitLabel, onSubmit, withEmail = true, withTerms = true, existingPhoto }) {
  const [v, setV] = useState(initial)
  const [photo, setPhoto] = useState(null)
  const [preview, setPreview] = useState(existingPhoto || null)
  const [errors, setErrors] = useState({})
  const [message, setMessage] = useState(null)
  const [busy, setBusy] = useState(false)
  const set = (k) => (e) => setV((x) => ({ ...x, [k]: e.target.type === 'checkbox' ? e.target.checked : e.target.value }))

  function pickPhoto(e) {
    const f = e.target.files?.[0]
    setErrors((x) => ({ ...x, photo: undefined }))
    if (!f) { setPhoto(null); setPreview(existingPhoto || null); return }
    if (!PHOTO_TYPES.includes(f.type)) { setErrors((x) => ({ ...x, photo: 'Please choose a JPG, PNG or WebP photo.' })); e.target.value = ''; return }
    if (f.size > MAX_PHOTO) { setErrors((x) => ({ ...x, photo: 'The photo must be 5 MB or smaller.' })); e.target.value = ''; return }
    setPhoto(f)
    setPreview(URL.createObjectURL(f))
  }

  async function submit(e) {
    e.preventDefault()
    setBusy(true); setErrors({}); setMessage(null)
    const fd = new FormData()
    Object.entries(v).forEach(([k, val]) => {
      if (k === 'accept_terms') { if (val) fd.append(k, '1') } else fd.append(k, val ?? '')
    })
    if (photo) fd.append('photo', photo)
    try {
      await onSubmit(fd)
    } catch (err) {
      setErrors(Object.fromEntries(Object.entries(err.errors || {}).map(([k, m]) => [k, m[0]])))
      setMessage(err.message)
    } finally {
      setBusy(false)
    }
  }

  const field = (id, label, { type = 'text', required = false, auto, hint, rows } = {}) => (
    <div className="field">
      <label htmlFor={`ag-${id}`}>{label}{required && ' *'}</label>
      {rows
        ? <textarea id={`ag-${id}`} rows={rows} value={v[id] ?? ''} onChange={set(id)} aria-invalid={!!errors[id]} />
        : <input id={`ag-${id}`} type={type} value={v[id] ?? ''} onChange={set(id)} autoComplete={auto} aria-invalid={!!errors[id]} />}
      {hint && !errors[id] && <span className="field-hint">{hint}</span>}
      {errors[id] && <span className="field-err">{errors[id]}</span>}
    </div>
  )

  return (
    <form className="form-card agent-form" onSubmit={submit} noValidate>
      {message && <p className="acc-note err" role="alert"><Icon name="info" size={16} /> <span>{message}</span></p>}
      {field('name', 'Full name', { required: true, auto: 'name' })}
      <div className="field-row">
        {withEmail && field('email', 'Email', { type: 'email', required: true, auto: 'email' })}
        {field('phone', 'Phone', { type: 'tel', required: true, auto: 'tel', hint: 'e.g. +255 712 345 678' })}
      </div>
      <div className="field">
        <label htmlFor="ag-photo">Photo</label>
        <div className="photo-pick">
          {preview ? <img src={preview} alt="Your photo preview" /> : <span className="photo-empty"><Icon name="user" size={28} /></span>}
          <input id="ag-photo" type="file" accept="image/jpeg,image/png,image/webp" onChange={pickPhoto} aria-invalid={!!errors.photo} />
        </div>
        {!errors.photo && <span className="field-hint">A clear head-and-shoulders photo. JPG, PNG or WebP, up to 5 MB.</span>}
        {errors.photo && <span className="field-err">{errors.photo}</span>}
      </div>
      {field('bio', 'Short bio', { rows: 4, hint: 'Your experience in real estate, in a few sentences.' })}
      <div className="field-row">
        {field('areas', 'Areas you cover', { hint: 'e.g. Masaki, Oyster Bay, Mbezi Beach' })}
        {field('specialty', 'Specialty', { hint: 'e.g. Residential sales, rentals, land' })}
      </div>
      {withTerms && (
        <>
          <label className="check">
            <input type="checkbox" checked={!!v.accept_terms} onChange={set('accept_terms')} aria-invalid={!!errors.accept_terms} />
            <span>I agree to the <Link to="/terms">Terms &amp; Conditions</Link> and have read the <Link to="/privacy">Privacy Policy</Link>, including how long applications are kept.</span>
          </label>
          {errors.accept_terms && <span className="field-err">Please agree to the Terms &amp; Conditions and the Privacy Policy.</span>}
        </>
      )}
      <button className="btn btn-green btn-block" type="submit" disabled={busy}>{busy ? <><span className="spinner" /> Sending…</> : submitLabel}</button>
    </form>
  )
}

function Done({ title, text }) {
  return (
    <div className="form-card agent-form" role="status">
      <div className="done-icon"><Icon name="check" size={28} /></div>
      <h3>{title}</h3>
      <p>{text}</p>
      <Link className="btn btn-outline" to="/">Back to the home page</Link>
    </div>
  )
}

export default function BecomeAgent() {
  const { COMPANY } = useCompany()
  usePageTitle('Become an Agent', 'Apply to list properties with Masaki Green Realty. Basic details only; every agent is approved by our team.')
  const [done, setDone] = useState(null)
  return (
    <>
      <PageHero eyebrow="Join us" title="Become an agent" crumbs={[['Home', '/'], ['Become an agent']]}
        text="Estate agents can apply to list properties on the Masaki Green Realty website. Our team reviews every application." />
      <section className="section-tight">
        <div className="container agent-layout">
          <div className="agent-intro">
            <h2 className="h-sm">How it works</h2>
            <ol className="agent-steps">
              <li><strong>Apply</strong> with your basic details below. No documents are needed at this stage.</li>
              <li><strong>We review</strong> your application and email you at each step. We may ask for more information.</li>
              <li><strong>Once approved</strong>, you get an agent account and can add listings. Every listing is checked by our team before it is published.</li>
            </ol>
            <p className="acc-small left">Questions? Call or WhatsApp {COMPANY.phoneDisplay} or email <a href={`mailto:${COMPANY.email}`}>{COMPANY.email}</a>.</p>
          </div>
          {done
            ? <Done title="Thank you for applying" text={done} />
            : <AgentForm initial={{ name: '', email: '', phone: '', bio: '', areas: '', specialty: '', accept_terms: false }} submitLabel="Send application"
                onSubmit={async (fd) => { const d = await apiSendForm('/agent-applications', fd); setDone(d.message) }} />}
        </div>
      </section>
    </>
  )
}

/** The private "more information needed" link from the email (DEC-087). */
export function UpdateAgentApplication() {
  const { COMPANY } = useCompany()
  useNoIndex()
  usePageTitle('Update your agent application')
  const { id } = useParams()
  const [sp] = useSearchParams()
  const query = { expires: sp.get('expires') || '', signature: sp.get('signature') || '' }
  const res = useApi(`/agent-applications/${id}`, query)
  const [done, setDone] = useState(null)
  const a = res.data?.application

  return (
    <>
      <PageHero eyebrow="Join us" title="Update your application" crumbs={[['Home', '/'], ['Become an agent', '/become-an-agent'], ['Update']]} />
      <section className="section-tight">
        <div className="container agent-narrow">
          {res.loading && <p className="acc-small" aria-busy="true">Loading your application…</p>}
          {res.error && (
            <div className="form-card agent-form" role="alert">
              <div className="done-icon"><Icon name="info" size={28} /></div>
              <h3>This link is no longer valid</h3>
              <p>It may have expired or already been used. Please contact us on {COMPANY.phoneDisplay} or <a href={`mailto:${COMPANY.email}`}>{COMPANY.email}</a>.</p>
            </div>
          )}
          {done && <Done title="Thank you" text={done} />}
          {a && !done && (
            <>
              {a.admin_note && <div className="acc-note ok agent-note"><Icon name="info" size={16} /> <span><strong>Our team asked:</strong> {a.admin_note}</span></div>}
              <AgentForm withEmail={false} withTerms={false} existingPhoto={a.photo_url} submitLabel="Send updated application"
                initial={{ name: a.name || '', phone: a.phone || '', bio: a.bio || '', areas: a.areas || '', specialty: a.specialty || '' }}
                onSubmit={async (fd) => {
                  const qs = new URLSearchParams(query).toString()
                  const d = await apiSendForm(`/agent-applications/${id}?${qs}`, fd)
                  setDone(d.message)
                }} />
            </>
          )}
        </div>
      </section>
    </>
  )
}
