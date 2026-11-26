import { COMPANY } from '../data/company'

/** One line for the brochure: the agent's allowed details, or the company (F22). */
export function agentLine(agent, companyName = COMPANY.name) {
  if (!agent) return companyName
  return [agent.name, agent.phone, agent.email].filter(Boolean).join(' · ')
}
