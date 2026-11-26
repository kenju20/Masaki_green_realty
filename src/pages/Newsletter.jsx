import { useEffect, useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import Icon from '../components/Icon'
import { usePageTitle } from '../lib/usePageTitle'
import { apiSend } from '../lib/api'

/* Newsletter result pages (F24, DEC-109). Confirmation arrives from the email link; the unsubscribe
   page takes the person off the list when it opens (link scanners in email programs don't run it). */
function Result({ icon = 'check', warn = false, title, children }) {
  return (
    <section className="section">
      <div className="container narrow">
        <div className={`form-card form-done ${warn ? 'form-failed' : ''}`} role="status">
          <div className={`done-icon ${warn ? 'warn' : ''}`}><Icon name={icon} size={28} /></div>
          <h1 className="h3">{title}</h1>
          {children}
          <div className="btn-row"><Link className="btn btn-outline" to="/properties">Browse properties</Link><Link className="btn btn-outline" to="/">Home</Link></div>
        </div>
      </div>
    </section>
  )
}

export function NewsletterConfirmed() {
  const [params] = useSearchParams()
  const invalid = params.get('link') === 'invalid'
  usePageTitle(invalid ? 'Confirmation link not valid' : 'Subscription confirmed', 'Masaki Green Realty newsletter')
  return invalid ? (
    <Result icon="info" warn title="This confirmation link has expired or isn't valid">
      <p>Links work for 7 days. Sign up again at the bottom of any page and we'll send you a new one.</p>
    </Result>
  ) : (
    <Result title="You're subscribed">
      <p>Thank you for confirming. You'll receive news and property updates from Masaki Green Realty. Every email has a link to unsubscribe.</p>
    </Result>
  )
}

export function NewsletterUnsubscribe() {
  const [params] = useSearchParams()
  const token = params.get('token') || ''
  const [state, setState] = useState({ status: token ? 'working' : 'error', text: 'This unsubscribe link is not complete. Please use the link from our email.' })
  usePageTitle('Unsubscribe', 'Masaki Green Realty newsletter')
  useEffect(() => {
    if (!token) return
    let live = true
    apiSend('POST', '/newsletter/unsubscribe', { token })
      .then((d) => live && setState({ status: 'done', text: d.message }))
      .catch((e) => live && setState({ status: 'error', text: e.status === 0 ? 'We couldn\'t reach the server. Please check your connection and open the link again.' : e.message }))
    return () => { live = false }
  }, [token])
  if (state.status === 'working') return <Result icon="info" title="Unsubscribing…"><p>One moment.</p></Result>
  return state.status === 'done'
    ? <Result title="You've been unsubscribed"><p>{state.text} Changed your mind? Sign up again at the bottom of any page.</p></Result>
    : <Result icon="info" warn title="We couldn't unsubscribe you"><p>{state.text}</p><p>Or email us and we'll remove you.</p></Result>
}
