import Icon from './Icon'
import { useCompany } from '../lib/company'
import logo from '../assets/brand/masaki-logo-full-color-360w.webp'

/*
  Who a listing is with (F22, DEC-019, DEC-086, DEC-103). For an agent's listing, only the
  details the admin allows arrive from the API (hidden ones are null). Company listings
  show "Listed by Masaki Green Realty". Contact buttons stay the company's (DEC-038).
*/
export default function AgentCard({ agent }) {
  const { COMPANY } = useCompany()
  if (!agent) {
    return (
      <div className="agent-card company">
        <span className="agent-card-label">Listed by</span>
        <div className="agent-card-head">
          <img src={logo} alt="" className="agent-card-logo" width="72" height="46" />
          <div>
            <strong>{COMPANY.name}</strong>
            <small><Icon name="pin" size={13} /> {COMPANY.addressLine}</small>
          </div>
        </div>
      </div>
    )
  }
  return (
    <div className="agent-card">
      <span className="agent-card-label">Your agent</span>
      <div className="agent-card-head">
        {agent.photo_url
          ? <img src={agent.photo_url} alt={agent.name} className="agent-card-photo" width="64" height="64" />
          : <span className="agent-card-photo empty" aria-hidden="true"><Icon name="user" size={26} /></span>}
        <div>
          <strong>{agent.name}</strong>
          {agent.specialty && <small>{agent.specialty}</small>}
        </div>
      </div>
      {agent.areas && <p className="agent-card-line"><Icon name="pin" size={14} /> {agent.areas}</p>}
      {agent.bio && <p className="agent-card-bio">{agent.bio}</p>}
      {(agent.phone || agent.email) && (
        <ul className="agent-card-contact">
          {agent.phone && <li><a href={`tel:${agent.phone.replace(/[^\d+]/g, '')}`}><Icon name="phone" size={15} /> {agent.phone}</a></li>}
          {agent.email && <li><a href={`mailto:${agent.email}`}><Icon name="mail" size={15} /> {agent.email}</a></li>}
        </ul>
      )}
      <p className="agent-card-note">Agent approved by {COMPANY.name}.</p>
    </div>
  )
}
