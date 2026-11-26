import { useMemo, useState } from 'react'
import { useCompany } from '../lib/company'
import { Link, useParams } from 'react-router-dom'
import Icon from '../components/Icon'
import PropertyImage from '../components/PropertyImage'
import { Breadcrumbs, PageHero, SectionHead } from '../components/Layout'
import { canonicalUrl, usePageTitle } from '../lib/usePageTitle'
import { Accordion, EnquiryForm, Empty } from '../components/Widgets'
import { MORE_SERVICES, SERVICES } from '../data/company'

const ALL_SERVICES = [...SERVICES, ...MORE_SERVICES]

import { categoryMeta } from '../data/insights'
import { toArticle } from '../lib/content'
import { useApi } from '../lib/useApi'
import { CardSkeletons, LoadError } from '../components/ApiState'
import ArticleCover from '../components/ArticleCover'
import { fmtDate } from '../lib/format'


/* ================= SERVICES ================= */
const jump = (slug) => (e) => { e.preventDefault(); document.getElementById(slug)?.scrollIntoView({ behavior: 'smooth' }) }

export function Services() {
  const { waLink } = useCompany()
  usePageTitle('Our Services', 'Property sales, rentals, management, investment advisory, consultation, legal inputs, joint ventures and marketing opportunities in Tanzania.')
  const [interest, setInterest] = useState({ type: SERVICES[0].interest, message: '' })
  const [formKey, setFormKey] = useState(0)
  function enquire(s) {
    setInterest({ type: s.interest, message: s.message || '' }); setFormKey((k) => k + 1)
    setTimeout(() => document.getElementById('service-enquiry')?.scrollIntoView({ behavior: 'smooth' }), 30)
  }
  const actions = (s) => (
    <div className="btn-row">
      <button className="btn btn-green" onClick={() => enquire(s)}>{s.cta}</button>
      <a className="btn btn-outline" href={waLink(`Hello Masaki Green Realty, I would like to ask about ${s.name}.`)} target="_blank" rel="noopener noreferrer"><Icon name="whatsapp" /> WhatsApp</a>
    </div>
  )
  return (
    <>
      <PageHero eyebrow="Our services" title="Real estate services for every stage" crumbs={[['Home', '/'], ['Services']]}
        text="Buying, selling, renting, managing or investing, with expert advice, legal support and partnerships along the way." />
      <nav className="container svc-jump-wrap" aria-label="Services on this page">
        <div className="svc-jump-group">
          <span className="svc-jump-label">Core services</span>
          <div className="svc-jump">{SERVICES.map((s) => <a key={s.slug} href={`/services#${s.slug}`} onClick={jump(s.slug)}><Icon name={s.icon} size={18} /> {s.name}</a>)}</div>
        </div>
        <div className="svc-jump-group">
          <span className="svc-jump-label">Advisory &amp; opportunities</span>
          <div className="svc-jump">{MORE_SERVICES.map((s) => <a key={s.slug} href={`/services#${s.slug}`} onClick={jump(s.slug)}><Icon name={s.icon} size={18} /> {s.name}</a>)}</div>
        </div>
      </nav>

      <div className="container svc-group-head">
        <SectionHead eyebrow="Core services" title="Buy, sell, rent and invest" />
      </div>
      {SERVICES.map((s, i) => (
        <section key={s.slug} id={s.slug} className={`section svc-detail ${i % 2 ? 'bg-soft' : ''}`}>
          <div className={`container svc-detail-in ${i % 2 ? 'rev' : ''}`}>
            <div className="svc-detail-media">
              <PropertyImage img={['mgr-0002-1', 'mgr-0001-2', 'mgr-0007-1', 'mgr-0003-1'][i]} alt="" label={false} />
              <span className="svc-num">0{i + 1}</span>
            </div>
            <div>
              <span className="svc-ico lg"><Icon name={s.icon} size={26} /></span>
              <h2>{s.name}</h2>
              <p className="lead">{s.short}</p>
              {s.long.map((t, k) => <p key={k}>{t}</p>)}
              <ul className="ticks">{s.points.map((pt) => <li key={pt}><Icon name="check" size={18} /> {pt}</li>)}</ul>
              {actions(s)}
            </div>
          </div>
        </section>
      ))}

      <section className="section bg-soft svc-more">
        <div className="container">
          <SectionHead eyebrow="Advisory & opportunities" title="Expert advice, legal support and partnerships" text="Services that support you around the property itself, from first advice to the people you work with." />
          <div className="svc-more-grid">
            {MORE_SERVICES.map((s) => (
              <article key={s.slug} id={s.slug} className="svc-more-card">
                <span className="svc-ico"><Icon name={s.icon} size={24} /></span>
                <h3>{s.name}</h3>
                <p className="lead">{s.short}</p>
                {s.long.map((t, k) => <p key={k}>{t}</p>)}
                <ul className="ticks">{s.points.map((pt) => <li key={pt}><Icon name="check" size={18} /> {pt}</li>)}</ul>
                {actions(s)}
              </article>
            ))}
          </div>
        </div>
      </section>

      <section className="section" id="service-enquiry">
        <div className="container narrow">
          <SectionHead eyebrow="Service enquiry" title="Tell us how we can help" center text="Choose the service you are interested in and send us a few details." />
          <EnquiryForm key={formKey} defaultType={interest.type} defaultMessage={interest.message} title="Service enquiry" source="service_form" />
        </div>
      </section>
    </>
  )
}

/* ================= ABOUT ================= */
export function About() {
  const { COMPANY, waLink } = useCompany()
  usePageTitle('About Us', 'Masaki Green Realty is a Tanzania-based real estate company headquartered in Masaki, Dar es Salaam.')
  return (
    <>
      <PageHero eyebrow="About us" title="Your trusted property partner in Tanzania" crumbs={[['Home', '/'], ['About Us']]}
        text="Professional property sales, rentals, property management and investment advisory." />
      <section className="section">
        <div className="container intro">
          <div className="intro-media">
            <PropertyImage img="mgr-0004-1" alt="Amber Coast Residences, Masaki (artist’s impression)" label={false} />
          </div>
          <div>
            <span className="eyebrow">Company overview</span>
            <h2>Making the property journey simple, transparent and reliable</h2>
            <p className="lead">Masaki Green Realty is a Tanzania-based real estate company headquartered in Masaki, Dar es Salaam, serving clients and property opportunities across Tanzania.</p>
            <p>We provide professional real estate services covering property sales, rentals, property management and investment advisory. Our focus is to connect individuals, families, businesses and investors with suitable property opportunities while making every stage of the real estate journey simple, transparent and reliable.</p>
            <p>Whether buying, selling, renting or investing, we are committed to providing dependable service and professional property guidance.</p>
          </div>
        </div>
      </section>

      <section className="section bg-soft">
        <div className="container about-us">
          <div>
            <span className="eyebrow">About us</span>
            <h2>More than a transaction</h2>
            <p>At Masaki Green Realty, we believe that finding the right property is more than a transaction; it is an important investment in the future.</p>
            <p>We serve a diverse market, from individuals and families seeking suitable homes to businesses and investors exploring residential and commercial property opportunities.</p>
            <p>Through our commitment to trust, integrity and transparency, we aim to build lasting relationships and deliver real estate solutions that meet our clients’ needs. Our goal is to make every property journey straightforward, rewarding and worthwhile.</p>
          </div>
          <div className="mv-cards">
            <div className="mv-card navy"><span className="eyebrow eyebrow-light">Our mission</span><p>{COMPANY.mission}</p></div>
            <div className="mv-card green"><span className="eyebrow eyebrow-light">Our vision</span><p>{COMPANY.vision}</p></div>
          </div>
        </div>
      </section>

      <section className="section">
        <div className="container">
          <SectionHead eyebrow="Core values" title="What we stand for" center />
          <div className="why-grid">
            {COMPANY.values.map((v, i) => (
              <div className="why" key={v.name}><span className="why-n">0{i + 1}</span><h3>{v.name}</h3><p>{v.text}</p></div>
            ))}
          </div>
        </div>
      </section>

      <section className="section bg-soft" id="team">
        <div className="container">
          <SectionHead eyebrow="Our team" title="The people behind Masaki Green Realty" center />
          <TeamGrid />
        </div>
      </section>

      <section className="section bg-navy">
        <div className="container positioning">
          <div>
            <span className="eyebrow eyebrow-light">Business positioning &amp; market coverage</span>
            <h2>Based in Masaki. Serving clients across Tanzania.</h2>
            <p>Based in Masaki, Dar es Salaam, Masaki Green Realty serves clients and property opportunities across Tanzania. Our market approach covers both general and premium real estate, including residential, commercial and investment properties.</p>
            <div className="tag-row">
              {['General market', 'Premium market', 'Residential', 'Commercial', 'Investment'].map((t) => <span key={t}>{t}</span>)}
            </div>
          </div>
          <div className="commit-card">
            <h3>Our commitment</h3>
            <p>We are committed to putting our clients first, maintaining professional standards and building relationships founded on trust and transparency.</p>
            <p>From the first enquiry to the completion of a property transaction, we aim to provide reliable guidance and a positive customer experience.</p>
          </div>
        </div>
      </section>

      <section className="section">
        <div className="container contact-cta">
          <div>
            <span className="eyebrow">Contact</span>
            <h2>Visit or contact our team</h2>
            <p>{COMPANY.addressLine}</p>
            <div className="btn-row"><Link to="/contact" className="btn btn-green">Contact us</Link><Link to="/services" className="btn btn-outline">Our services</Link></div>
          </div>
          <div className="contact-cta-cards">
            <a href={COMPANY.phoneHref} className="ccard"><Icon name="phone" /><span><small>Telephone</small>{COMPANY.phoneDisplay}</span></a>
            <a href={waLink()} target="_blank" rel="noopener noreferrer" className="ccard"><Icon name="whatsapp" /><span><small>WhatsApp</small>{COMPANY.whatsappDisplay}</span></a>
            <a href={`mailto:${COMPANY.email}`} className="ccard"><Icon name="mail" /><span><small>Email</small>{COMPANY.email}</span></a>
            <a href={COMPANY.website} className="ccard" target="_blank" rel="noopener noreferrer"><Icon name="link" /><span><small>Website</small>{COMPANY.domain}</span></a>
          </div>
        </div>
      </section>
    </>
  )
}

/* ================= INSIGHTS ================= */
function ArticleCard({ a }) {
  return (
    <Link to={`/insights/${a.slug}`} className="acard">
      <div className="acard-media"><ArticleCover article={a} /></div>
      <div className="acard-body">
        <span className="acard-cat">{a.category}</span>
        <h3>{a.title}</h3>
        <p>{a.summary}</p>
        <span className="acard-meta"><Icon name="calendar" size={14} /> {fmtDate(a.date)} · {a.readMins} min read</span>
      </div>
    </Link>
  )
}

export function Insights() {
  usePageTitle('Insights', 'Guides on buying, renting, property management and investment in Tanzania.')
  const [cat, setCat] = useState('')
  const [q, setQ] = useState('')
  const [page, setPage] = useState(1)
  // Published articles from Admin > Insights (F26a, DEC-111); filtered in the browser as before
  const { data, error, loading, reload } = useApi('/insights', { per_page: 50 })
  const all = useMemo(() => (data?.data || []).map(toArticle), [data])
  const list = useMemo(() => all.filter((a) => (!cat || a.category === cat) && (!q.trim() || (a.title + a.summary + a.tags.join(' ')).toLowerCase().includes(q.toLowerCase().trim()))), [all, cat, q])
  const PER = 6
  const pages = Math.max(1, Math.ceil(list.length / PER))
  const shown = list.slice((page - 1) * PER, page * PER)
  const [lead, ...rest] = shown
  const usedCats = [...new Set(all.map((a) => a.category))]
  return (
    <>
      <PageHero eyebrow="Insights" title="Property insights and guides" crumbs={[['Home', '/'], ['Insights']]}
        text="Practical guidance for buyers, tenants, owners and investors." />
      <section className="section-tight">
        <div className="container">
          <div className="blog-bar">
            <div className="chip-row" role="tablist" aria-label="Article categories">
              <button className={!cat ? 'on' : ''} onClick={() => { setCat(''); setPage(1) }}>All</button>
              {usedCats.map((c) => <button key={c} className={cat === c ? 'on' : ''} onClick={() => { setCat(c); setPage(1) }}>{c}</button>)}
            </div>
            <label className="blog-search"><Icon name="search" size={18} /><span className="sr-only">Search articles</span>
              <input placeholder="Search articles" value={q} onChange={(e) => { setQ(e.target.value); setPage(1) }} /></label>
          </div>
          {loading ? <CardSkeletons n={3} className="grid-3" />
          : error ? <LoadError error={error} onRetry={reload} title="We could not load the articles" />
          : !all.length ? (
            <Empty icon="file" title="Articles coming soon" text="Our team is preparing guides for buyers, tenants, owners and investors. Please check back soon." />
          ) : !list.length ? (
            <Empty title="No articles found" text="Try a different search or category.">
              <button className="btn btn-green" onClick={() => { setCat(''); setQ('') }}>Show all articles</button>
            </Empty>
          ) : (
            <>
              {lead && (
                <Link to={`/insights/${lead.slug}`} className="acard-lead">
                  <div className="acard-media"><ArticleCover article={lead} large /></div>
                  <div className="acard-body">
                    <span className="acard-cat">{lead.category}</span>
                    <h2>{lead.title}</h2>
                    <p>{lead.summary}</p>
                    <span className="acard-meta"><Icon name="calendar" size={14} /> {fmtDate(lead.date)} · {lead.readMins} min read</span>
                    <span className="link-arrow">Read article <Icon name="arrow" size={16} /></span>
                  </div>
                </Link>
              )}
              <div className="grid-3">{rest.map((a) => <ArticleCard key={a.slug} a={a} />)}</div>
              {pages > 1 && (
                <nav className="pagination" aria-label="Pagination">
                  {Array.from({ length: pages }, (_, i) => i + 1).map((n) => <button key={n} className={n === page ? 'on' : ''} onClick={() => setPage(n)}>{n}</button>)}
                </nav>
              )}
            </>
          )}
        </div>
      </section>
    </>
  )
}

export function Article() {
  const { slug } = useParams()
  const one = useApi(`/insights/${slug}`)
  const others = useApi('/insights', { per_page: 50 })
  const a = one.data?.article ? toArticle(one.data.article) : null
  const shareUrl = canonicalUrl(`/insights/${slug}`)
  usePageTitle(a ? (a.seo.title || a.title) : one.loading ? 'Insights' : 'Article not found', a?.seo.description || a?.summary)
  if (one.loading) return <div className="container section"><CardSkeletons n={1} className="grid-1" /></div>
  if (one.error && one.error.status !== 404) return <div className="container section"><LoadError error={one.error} onRetry={one.reload} title="We could not load this article" /></div>
  if (!a) return <div className="container section"><Empty title="Article not found"><Link className="btn btn-green" to="/insights">All insights</Link></Empty></div>
  const related = (others.data?.data || []).map(toArticle).filter((x) => x.slug !== a.slug).sort((x, y) => (y.category === a.category) - (x.category === a.category)).slice(0, 3)
  const svcSlug = categoryMeta(a.category).service
  const svc = ALL_SERVICES.find((x) => x.slug === svcSlug) || SERVICES[0]
  return (
    <>
      <article>
        <header className="article-head">
          <div className="container narrow">
            <Breadcrumbs items={[['Home', '/'], ['Insights', '/insights'], [a.category]]} />
            <span className="acard-cat">{a.category}</span>
            <h1>{a.title}</h1>
            <p className="article-sum">{a.summary}</p>
            <div className="article-meta">
              <span><Icon name="users" size={15} /> Masaki Green Realty team</span>
              <span><Icon name="calendar" size={15} /> Published {fmtDate(a.date)}</span>
              <span><Icon name="clock" size={15} /> {a.readMins} min read</span>
            </div>
          </div>
        </header>
        <div className="container narrow">
          <div className="article-img"><ArticleCover article={a} large /></div>
          <p className="notice-inline"><Icon name="info" size={16} /> General information only, not legal or financial advice.</p>
          <div className="prose">
            {a.body.map((b, i) => b.h ? <h2 key={i}>{b.h}</h2> : b.list ? <ul key={i}>{b.list.map((l) => <li key={l}>{l}</li>)}</ul> : <p key={i}>{b.p}</p>)}
          </div>
          {a.tags.length > 0 && <div className="article-tags">{a.tags.map((t) => <span key={t}>#{t}</span>)}</div>}
          <div className="article-cta">
            <div><h3>Need help with {svc.name.toLowerCase()}?</h3><p>Our team can guide you through the next step.</p></div>
            <div className="btn-row"><Link to={`/services#${svc.slug}`} className="btn btn-green">{svc.name}</Link><Link to="/properties" className="btn btn-outline">Browse properties</Link></div>
          </div>
          <div className="share left">
            <span>Share this article</span>
            <a href={`https://wa.me/?text=${encodeURIComponent(`${a.title} ${shareUrl}`)}`} target="_blank" rel="noopener noreferrer" aria-label="Share on WhatsApp"><Icon name="whatsapp" size={17} /></a>
            <a href={`https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(shareUrl)}`} target="_blank" rel="noopener noreferrer" aria-label="Share on Facebook"><Icon name="facebook" size={17} /></a>
            <a href={`https://twitter.com/intent/tweet?text=${encodeURIComponent(a.title)}&url=${encodeURIComponent(shareUrl)}`} target="_blank" rel="noopener noreferrer" aria-label="Share on X"><Icon name="xsocial" size={16} /></a>
            <a href={`mailto:?subject=${encodeURIComponent(a.title)}&body=${encodeURIComponent(shareUrl)}`} aria-label="Share by email"><Icon name="mail" size={17} /></a>
          </div>
        </div>
      </article>
      {related.length > 0 && (
        <section className="section bg-soft">
          <div className="container">
            <h2 className="h-md">Related articles</h2>
            <div className="grid-3">{related.map((r) => <ArticleCard key={r.slug} a={r} />)}</div>
          </div>
        </section>
      )}
    </>
  )
}

/* ================= FAQ ================= */
export function FAQ() {
  const { waLink } = useCompany()
  usePageTitle('Frequently Asked Questions', 'Answers to common questions about buying, renting and investing in property in Tanzania, including guidance for international buyers and tenants.')
  const [group, setGroup] = useState(0)
  // Questions from Admin > FAQ (F26a, DEC-112)
  const { data, error, loading, reload } = useApi('/faq')
  const groups = data?.data || []
  const g = groups[Math.min(group, Math.max(0, groups.length - 1))]
  return (
    <>
      <PageHero eyebrow="FAQ" title="Frequently asked questions" crumbs={[['Home', '/'], ['FAQ']]}
        text="Answers to common questions from clients in Tanzania and abroad: buying, renting, investing and using this website." />
      <section className="section-tight">
        <div className="container faq-layout">
          <nav className="faq-nav" aria-label="FAQ topics">
            {groups.map((x, i) => <button key={x.group} className={x === g ? 'on' : ''} onClick={() => setGroup(i)}>{x.group}<Icon name="right" size={16} /></button>)}
            <div className="faq-help">
              <h3>Still have a question?</h3>
              <p>Our team is happy to help.</p>
              <a className="btn btn-green btn-block" href={waLink('Hello Masaki Green Realty, I have a question.')} target="_blank" rel="noopener noreferrer"><Icon name="whatsapp" /> WhatsApp us</a>
              <Link className="btn btn-outline btn-block" to="/contact">Contact us</Link>
            </div>
          </nav>
          <div>
            {loading ? <CardSkeletons n={1} className="grid-1" />
            : error ? <LoadError error={error} onRetry={reload} title="We could not load the questions" />
            : !g ? <Empty title="No questions yet" text="Please contact us with your question." />
            : (
              <>
                <h2 className="h-md">{g.group}</h2>
                {g.note && <p className="faq-note"><Icon name="info" size={16} /> <span>{g.note}</span></p>}
                <Accordion key={g.group} items={g.items} idPrefix={`faq${groups.indexOf(g)}`} />
              </>
            )}
          </div>
        </div>
      </section>
    </>
  )
}

/* ================= CONTACT ================= */
export function Contact() {
  const { COMPANY, waLink } = useCompany()
  usePageTitle('Contact Us', `Contact ${COMPANY.name}: ${COMPANY.addressLine}. Telephone ${COMPANY.phoneDisplay}, WhatsApp ${COMPANY.whatsappDisplay}.`)
  return (
    <>
      <PageHero eyebrow="Contact us" title="Let’s talk property" crumbs={[['Home', '/'], ['Contact']]}
        text="Call, WhatsApp, email or visit our office in Masaki. Or send an enquiry below." />
      <section className="section-tight">
        <div className="container contact-layout">
          <div className="contact-info">
            <a href={COMPANY.phoneHref} className="cinfo"><span className="svc-ico"><Icon name="phone" /></span><span><small>Telephone</small><strong>{COMPANY.phoneDisplay}</strong></span></a>
            <a href={waLink('Hello Masaki Green Realty, I have a property enquiry.')} target="_blank" rel="noopener noreferrer" className="cinfo"><span className="svc-ico"><Icon name="whatsapp" /></span><span><small>WhatsApp</small><strong>{COMPANY.whatsappDisplay}</strong></span></a>
            <a href={`mailto:${COMPANY.email}`} className="cinfo"><span className="svc-ico"><Icon name="mail" /></span><span><small>Email</small><strong>{COMPANY.email}</strong></span></a>
            <div className="cinfo"><span className="svc-ico"><Icon name="pin" /></span><span><small>Office</small><strong>{COMPANY.address[0]}, {COMPANY.address[1]}<br />{COMPANY.address[2]}</strong></span></div>
          </div>
          <EnquiryForm title="Send us an enquiry" />
        </div>
      </section>
    </>
  )
}

/* ================= LEGAL ================= */
// Text from Super admin > Legal pages (F26a, DEC-112).
// Privacy, Terms and Cookies from Super admin > Legal pages (F26a, DEC-112). The review notice shows
// until the Super admin switches it off for that page.
const LEGAL_TITLES = { privacy: 'Privacy Policy', terms: 'Terms and Conditions', cookies: 'Cookies and Browser Storage' }

export function Legal({ page }) {
  const { data, error, loading, reload } = useApi(`/pages/${page}`)
  const d = data?.page
  const title = d?.title || LEGAL_TITLES[page]
  usePageTitle(title, d?.seo?.description)
  return (
    <>
      <PageHero eyebrow="Legal" title={title} crumbs={[['Home', '/'], [title]]} />
      <section className="section-tight">
        <div className="container narrow">
          {loading ? <CardSkeletons n={1} className="grid-1" />
          : error ? <LoadError error={error} onRetry={reload} title="We could not load this page" />
          : (
            <>
              {d.draft_notice
                ? <p className="notice-inline warn"><Icon name="info" size={18} /> <span><strong>Draft, last updated {fmtDate(d.updated)}.</strong> This text is pending review by a qualified Tanzanian legal adviser before the website goes live.</span></p>
                : d.updated && <p className="legal-updated">Last updated {fmtDate(d.updated)}</p>}
              <div className="prose">
                {d.intro && <p className="lead">{d.intro}</p>}
                {d.sections.map((sec) => (
                  <section key={sec.title}>
                    <h2>{sec.title}</h2>
                    <Blocks blocks={sec.body} />
                  </section>
                ))}
              </div>
            </>
          )}
        </div>
      </section>
    </>
  )
}

/** Headings, paragraphs and bullet lists from the simple editor (DEC-110), always shown as text. */
export function Blocks({ blocks }) {
  return blocks.map((b, i) => b.h ? <h3 key={i}>{b.h}</h3> : b.list ? <ul key={i}>{b.list.map((li, k) => <li key={k}>{li}</li>)}</ul> : <p key={i}>{b.p}</p>)
}

/* About page team from Admin > Team (F26a, DEC-112) */
function TeamGrid() {
  const { COMPANY } = useCompany()
  const { data, error, loading, reload } = useApi('/team')
  if (loading) return <CardSkeletons n={2} className="team-grid" />
  if (error) return <LoadError error={error} onRetry={reload} title="We could not load the team" />
  return (
    <div className="team-grid">
      {(data?.data || []).map((m) => (
        <article className="team-card" key={m.name}>
          {m.photo && <img className="team-photo" src={m.photo.small} srcSet={`${m.photo.small} 400w, ${m.photo.url} 800w`} sizes="(max-width: 700px) 120px, 160px" width="400" height="400" loading="lazy" decoding="async"
            alt={[m.name, m.role, COMPANY.name].filter(Boolean).join(', ')} />}
          <div>
            <h3 className={m.role ? undefined : 'no-role'}>{m.name}</h3>
            {m.role && <p className="team-role">{m.role}</p>}
            {m.bio.map((t, k) => <p key={k}>{t}</p>)}
          </div>
        </article>
      ))}
    </div>
  )
}

export function NotFound() {
  usePageTitle('Page not found')
  return (
    <div className="container section">
      <Empty icon="map" title="Page not found" text="The page you are looking for does not exist or has moved.">
        <div className="btn-row center"><Link className="btn btn-green" to="/">Go to homepage</Link><Link className="btn btn-outline" to="/properties">Browse properties</Link></div>
      </Empty>
    </div>
  )
}

