import { useState } from 'react'
import { Link, Navigate, useLocation, useNavigate, useSearchParams } from 'react-router-dom'
import Icon from '../components/Icon'
import { PageHero } from '../components/Layout'
import { apiSend } from '../lib/api'
import { useAuth } from '../lib/useAuth'
import { useNoIndex, usePageTitle } from '../lib/usePageTitle'

/*
  Client accounts (F20, DEC-016, DEC-033): register, sign in, sign out, reset password,
  edit profile. Saved properties stay in the browser; no saved searches or history.
  Backend: /api/auth/* (B3), cookie sessions through Laravel Sanctum.
*/

function useForm(initial) {
  const [values, setValues] = useState(initial)
  const [errors, setErrors] = useState({})
  const [busy, setBusy] = useState(false)
  const [message, setMessage] = useState(null)
  const set = (k) => (e) => setValues((v) => ({ ...v, [k]: e.target.type === 'checkbox' ? e.target.checked : e.target.value }))
  async function run(fn) {
    setBusy(true); setErrors({}); setMessage(null)
    try {
      return await fn()
    } catch (e) {
      setErrors(Object.fromEntries(Object.entries(e.errors || {}).map(([k, v]) => [k, v[0]])))
      setMessage({ tone: 'err', text: e.message, data: e.data })
      return undefined
    } finally {
      setBusy(false)
    }
  }
  return { values, set, setValues, errors, busy, message, setMessage, run }
}

function Field({ id, label, type = 'text', form, auto, hint, required = true }) {
  const err = form.errors[id]
  return (
    <div className="field">
      <label htmlFor={`acc-${id}`}>{label}{required && ' *'}</label>
      <input id={`acc-${id}`} type={type} value={form.values[id] ?? ''} onChange={form.set(id)} autoComplete={auto}
        aria-invalid={!!err} aria-describedby={err ? `acc-${id}-err` : hint ? `acc-${id}-hint` : undefined} />
      {hint && !err && <span className="field-hint" id={`acc-${id}-hint`}>{hint}</span>}
      {err && <span className="field-err" id={`acc-${id}-err`}>{err}</span>}
    </div>
  )
}

function Note({ message }) {
  if (!message) return null
  return <p className={`acc-note ${message.tone}`} role={message.tone === 'err' ? 'alert' : 'status'}><Icon name={message.tone === 'err' ? 'info' : 'check'} size={16} /> <span>{message.text}</span></p>
}

function Shell({ title, eyebrow = 'My account', text, children }) {
  useNoIndex()
  usePageTitle(title)
  return (
    <>
      <PageHero eyebrow={eyebrow} title={title} crumbs={[['Home', '/'], [title]]} text={text} />
      <section className="section-tight"><div className="container acc-wrap">{children}</div></section>
    </>
  )
}

function ResendLink({ email }) {
  const [sent, setSent] = useState(null)
  async function resend() {
    try {
      const d = await apiSend('POST', '/auth/email/resend', { email })
      setSent(d.message)
    } catch (e) {
      setSent(e.message)
    }
  }
  return sent ? <p className="acc-small">{sent}</p> : <button type="button" className="link-btn" onClick={resend}>Send the confirmation link again</button>
}

const PASSWORD_HINT = 'At least 10 characters.'

export function Register() {
  const form = useForm({ name: '', email: '', phone: '', password: '', password_confirmation: '', accept_privacy: false })
  const [done, setDone] = useState(null)
  const { user } = useAuth()
  if (user) return <Navigate to="/account" replace />
  async function submit(e) {
    e.preventDefault()
    const d = await form.run(() => apiSend('POST', '/auth/register', form.values))
    if (d) setDone(form.values.email)
  }
  if (done) {
    return (
      <Shell title="Check your email">
        <div className="form-card acc-card" role="status">
          <div className="done-icon"><Icon name="mail" size={28} /></div>
          <h3>Confirm your email address</h3>
          <p>We sent a link to <strong>{done}</strong>. Open it to confirm your address, then sign in.</p>
          <ResendLink email={done} />
          <p className="acc-small"><Link to="/account/login">Go to sign in</Link></p>
        </div>
      </Shell>
    )
  }
  return (
    <Shell title="Create an account" text="A free account for Masaki Green Realty clients. Saved properties stay on this device.">
      <form className="form-card acc-card" onSubmit={submit} noValidate>
        <Note message={form.message} />
        <Field id="name" label="Full name" form={form} auto="name" />
        <Field id="email" label="Email" type="email" form={form} auto="email" />
        <Field id="phone" label="Phone" type="tel" form={form} auto="tel" required={false} />
        <Field id="password" label="Password" type="password" form={form} auto="new-password" hint={PASSWORD_HINT} />
        <Field id="password_confirmation" label="Repeat password" type="password" form={form} auto="new-password" />
        <label className="check">
          <input type="checkbox" checked={form.values.accept_privacy} onChange={form.set('accept_privacy')} aria-invalid={!!form.errors.accept_privacy} />
          <span>I have read the <Link to="/privacy">Privacy Policy</Link> and agree to Masaki Green Realty keeping my account details.</span>
        </label>
        {form.errors.accept_privacy && <span className="field-err">{form.errors.accept_privacy}</span>}
        <button className="btn btn-green btn-block" type="submit" disabled={form.busy}>{form.busy ? <><span className="spinner" /> Creating…</> : 'Create account'}</button>
        <p className="acc-small">Already have an account? <Link to="/account/login">Sign in</Link></p>
      </form>
    </Shell>
  )
}

export function Login() {
  const form = useForm({ email: '', password: '', remember: false })
  const { user, login } = useAuth()
  const nav = useNavigate()
  const from = useLocation().state?.from
  if (user) return <Navigate to="/account" replace />
  async function submit(e) {
    e.preventDefault()
    const ok = await form.run(() => login(form.values.email, form.values.password, form.values.remember))
    if (ok) nav(from || '/account', { replace: true })
  }
  const needsVerification = form.message?.data?.needs_verification
  return (
    <Shell title="Sign in" text="For Masaki Green Realty clients. Agents and staff have their own sign-in page.">
      <form className="form-card acc-card" onSubmit={submit} noValidate>
        <Note message={form.message} />
        {needsVerification && <ResendLink email={form.values.email} />}
        <Field id="email" label="Email" type="email" form={form} auto="email" />
        <Field id="password" label="Password" type="password" form={form} auto="current-password" />
        <label className="check"><input type="checkbox" checked={form.values.remember} onChange={form.set('remember')} /> <span>Keep me signed in on this device</span></label>
        <button className="btn btn-green btn-block" type="submit" disabled={form.busy}>{form.busy ? <><span className="spinner" /> Signing in…</> : 'Sign in'}</button>
        <p className="acc-small"><Link to="/account/forgot-password">Forgot your password?</Link></p>
        <p className="acc-small">New here? <Link to="/account/register">Create an account</Link></p>
      </form>
    </Shell>
  )
}

export function ForgotPassword() {
  const form = useForm({ email: '' })
  async function submit(e) {
    e.preventDefault()
    const d = await form.run(() => apiSend('POST', '/auth/forgot-password', form.values))
    if (d) form.setMessage({ tone: 'ok', text: d.message })
  }
  return (
    <Shell title="Reset your password" text="Enter your account email and we will send you a link to choose a new password.">
      <form className="form-card acc-card" onSubmit={submit} noValidate>
        <Note message={form.message} />
        <Field id="email" label="Email" type="email" form={form} auto="email" />
        <button className="btn btn-green btn-block" type="submit" disabled={form.busy}>Send reset link</button>
        <p className="acc-small"><Link to="/account/login">Back to sign in</Link></p>
      </form>
    </Shell>
  )
}

export function ResetPassword() {
  const [sp] = useSearchParams()
  const form = useForm({ email: sp.get('email') || '', password: '', password_confirmation: '' })
  const [done, setDone] = useState(null)
  async function submit(e) {
    e.preventDefault()
    const d = await form.run(() => apiSend('POST', '/auth/reset-password', { ...form.values, token: sp.get('token') || '' }))
    if (d) setDone(d.message)
  }
  return (
    <Shell title="Choose a new password">
      {done ? (
        <div className="form-card acc-card" role="status">
          <div className="done-icon"><Icon name="check" size={28} /></div>
          <p>{done}</p>
          <Link className="btn btn-green btn-block" to="/account/login">Sign in</Link>
        </div>
      ) : (
        <form className="form-card acc-card" onSubmit={submit} noValidate>
          {!sp.get('token') && <p className="acc-note err" role="alert">This link is incomplete. Please use the link from the email, or <Link to="/account/forgot-password">ask for a new one</Link>.</p>}
          <Note message={form.message} />
          <Field id="email" label="Email" type="email" form={form} auto="email" />
          <Field id="password" label="New password" type="password" form={form} auto="new-password" hint={PASSWORD_HINT} />
          <Field id="password_confirmation" label="Repeat new password" type="password" form={form} auto="new-password" />
          <button className="btn btn-green btn-block" type="submit" disabled={form.busy}>Save new password</button>
        </form>
      )}
    </Shell>
  )
}

export function AccountHome() {
  const { user, ready, setUser, logout } = useAuth()
  const [sp] = useSearchParams()
  const nav = useNavigate()
  const profile = useForm({ name: '', email: '', phone: '' })
  const pwd = useForm({ current_password: '', password: '', password_confirmation: '' })
  const [loadedFor, setLoadedFor] = useState(null)
  if (user && loadedFor !== user.id) { // fill the form once the account is known
    setLoadedFor(user.id)
    profile.setValues({ name: user.name, email: user.email, phone: user.phone || '' })
  }
  if (!ready) return <Shell title="My account"><p className="acc-small" aria-busy="true">Loading your account…</p></Shell>
  if (!user) {
    return sp.get('verified')
      ? <Shell title="Email confirmed"><div className="form-card acc-card" role="status"><div className="done-icon"><Icon name="check" size={28} /></div><p>Thank you: your email address is confirmed. You can now sign in.</p><Link className="btn btn-green btn-block" to="/account/login">Sign in</Link></div></Shell>
      : <Navigate to="/account/login" replace state={{ from: '/account' }} />
  }

  async function saveProfile(e) {
    e.preventDefault()
    const d = await profile.run(() => apiSend('PUT', '/auth/profile', profile.values))
    if (!d) return
    setUser(d.user)
    profile.setMessage({ tone: 'ok', text: d.email_verification_sent ? 'Saved. We sent a link to your new email address: please confirm it.' : 'Your details are saved.' })
  }
  async function savePassword(e) {
    e.preventDefault()
    const d = await pwd.run(() => apiSend('PUT', '/auth/password', pwd.values))
    if (!d) return
    pwd.setValues({ current_password: '', password: '', password_confirmation: '' })
    pwd.setMessage({ tone: 'ok', text: d.message })
  }
  async function signOut() {
    await logout()
    nav('/', { replace: true })
  }

  return (
    <Shell title="My account" text={`Signed in as ${user.email}`}>
      {sp.get('verified') && <p className="acc-note ok" role="status"><Icon name="check" size={16} /> <span>Your email address is confirmed.</span></p>}
      {!user.email_verified && <p className="acc-note err" role="status"><Icon name="info" size={16} /> <span>Please confirm your new email address using the link we sent.</span></p>}
      <div className="acc-grid">
        <form className="form-card" onSubmit={saveProfile} noValidate>
          <h3>Your details</h3>
          <Note message={profile.message} />
          <Field id="name" label="Full name" form={profile} auto="name" />
          <Field id="email" label="Email" type="email" form={profile} auto="email" hint="Changing it means confirming the new address." />
          <Field id="phone" label="Phone" type="tel" form={profile} auto="tel" required={false} />
          <button className="btn btn-green" type="submit" disabled={profile.busy}>Save details</button>
        </form>
        <form className="form-card" onSubmit={savePassword} noValidate>
          <h3>Change password</h3>
          <Note message={pwd.message} />
          <Field id="current_password" label="Current password" type="password" form={pwd} auto="current-password" />
          <Field id="password" label="New password" type="password" form={pwd} auto="new-password" hint={PASSWORD_HINT} />
          <Field id="password_confirmation" label="Repeat new password" type="password" form={pwd} auto="new-password" />
          <button className="btn btn-outline" type="submit" disabled={pwd.busy}>Change password</button>
        </form>
      </div>
      <div className="acc-foot">
        <p className="acc-small"><Icon name="heart" size={15} /> Your <Link to="/saved">saved properties</Link> are kept in this browser on this device.</p>
        <button className="btn btn-outline btn-sm" onClick={signOut}>Sign out</button>
      </div>
    </Shell>
  )
}
