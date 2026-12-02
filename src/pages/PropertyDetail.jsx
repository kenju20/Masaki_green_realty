import { useEffect, useState } from 'react'
import { useCompany } from '../lib/company'
import { Link, useLocation, useParams } from 'react-router-dom'
import Icon from '../components/Icon'
import PropertyImage from '../components/PropertyImage'
import { Breadcrumbs } from '../components/Layout'
import { canonicalUrl, usePageTitle } from '../lib/usePageTitle'
import { EnquiryForm, Empty, PropertyCard } from '../components/Widgets'
import { useApi } from '../lib/useApi'
import { toListing } from '../lib/listings'
import { LoadError } from '../components/ApiState'
import { approxPrice, bedsText, formatPrice, fmtDate, fullLocation, priceTag, priceTerms, rateNote, rentSuffix, sizeLabel, txLabel } from '../lib/format'
import { useStore } from '../lib/useStore'
import AgentCard from '../components/AgentCard'

const imgAlt = (p, i) => `${p.title}, ${p.area} — image ${i + 1} of ${p.gallery.length}`

function Gallery({ p }) {
  const [i, setI] = useState(0)
  const [lb, setLb] = useState(false)
  const n = p.gallery.length
  const go = (d) => setI((x) => (x + d + n) % n)
  useEffect(() => {
    if (!lb) return
    const k = (e) => { if (e.key === 'Escape') setLb(false); if (e.key === 'ArrowRight') go(1); if (e.key === 'ArrowLeft') go(-1) }
    window.addEventListener('keydown', k)
    document.body.style.overflow = 'hidden'
    return () => { window.removeEventListener('keydown', k); document.body.style.overflow = '' }
  })
  return (
    <div className="gallery">
      <div className="gallery-main">
        <button className="gallery-open" onClick={() => setLb(true)} aria-label="Open full-screen gallery">
          <PropertyImage img={p.gallery[i]} alt={imgAlt(p, i)} eager sizes="(max-width: 1000px) 100vw, 66vw" />
        </button>
        {n > 1 && <>
          <button className="gal-nav prev" onClick={() => go(-1)} aria-label="Previous image"><Icon name="left" /></button>
          <button className="gal-nav next" onClick={() => go(1)} aria-label="Next image"><Icon name="right" /></button>
        </>}
        <span className="gal-count"><Icon name="image" size={15} /> {i + 1} / {n}</span>
        <button className="gal-expand" onClick={() => setLb(true)} aria-label="Full screen"><Icon name="expand" size={18} /></button>
      </div>
      {n > 1 && (
        <div className="gallery-thumbs" role="tablist" aria-label="Gallery images">
          {p.gallery.map((g, k) => (
            <button key={k} role="tab" aria-selected={k === i} className={k === i ? 'on' : ''} onClick={() => setI(k)} aria-label={`Show image ${k + 1}`}>
              <PropertyImage img={g} alt="" label={false} sizes="160px" />
            </button>
          ))}
        </div>
      )}
      {lb && (
        <div className="lightbox" role="dialog" aria-modal="true" aria-label="Image gallery" onClick={(e) => e.target === e.currentTarget && setLb(false)}>
          <button className="lb-close" onClick={() => setLb(false)} aria-label="Close gallery"><Icon name="x" size={26} /></button>
          <button className="lb-nav prev" onClick={() => go(-1)} aria-label="Previous image"><Icon name="left" size={30} /></button>
          <div className="lb-img"><PropertyImage img={p.gallery[i]} alt={imgAlt(p, i)} sizes="100vw" /></div>
          <button className="lb-nav next" onClick={() => go(1)} aria-label="Next image"><Icon name="right" size={30} /></button>
          <span className="lb-count">{i + 1} / {n} · {p.title}</span>
        </div>
      )}
    </div>
  )
}

/*
  Listing videos (fix, DEC-125). Videos were uploaded and stored (B6) but the page never showed
  them. They play as uploaded (no FFmpeg on the hosting, DEC-034); no `type` is given so browsers
  that can play an iPhone .mov (H.264) do, and if one can't, a link to open the file is shown.
*/
function VideoItem({ v, n, title }) {
  const [failed, setFailed] = useState(false)
  const label = v.caption || (n > 1 ? `${title} video` : `${title} video tour`)
  return (
    <figure className="detail-video">
      <video src={v.url} controls playsInline preload="metadata" aria-label={label} onError={() => setFailed(true)} />
      {v.caption && <figcaption>{v.caption}</figcaption>}
      {failed && <p className="detail-video-fallback">This browser can't play this video here. <a href={v.url} target="_blank" rel="noopener noreferrer">Open the video</a></p>}
    </figure>
  )
}

function Videos({ p }) {
  if (!p.videos?.length) return null
  return (
    <div className="detail-block" id="videos">
      <h2>{p.videos.length === 1 ? 'Video' : 'Videos'}</h2>
      <div className="detail-videos">{p.videos.map((v, k) => <VideoItem key={v.url || k} v={v} n={p.videos.length} title={p.title} />)}</div>
    </div>
  )
}

function ShareBox({ p }) {
  const { COMPANY } = useCompany()
  const { toast } = useStore()
  // The page's real address, so share links also work in the pre-rendered page (F16)
  const url = canonicalUrl(useLocation().pathname)
  const text = `${p.title} (${p.ref}) — ${COMPANY.name}`
  async function copy() {
    try { await navigator.clipboard.writeText(url); toast('Link copied to clipboard') }
    catch { toast('Copy not available here — select the address bar to copy the link', 'warn') }
  }
  return (
    <div className="share">
      <span>Share</span>
      <button onClick={copy} aria-label="Copy link"><Icon name="link" size={17} /></button>
      <a href={`https://wa.me/?text=${encodeURIComponent(`${text} ${url}`)}`} target="_blank" rel="noopener noreferrer" aria-label="Share on WhatsApp"><Icon name="whatsapp" size={17} /></a>
      <a href={`https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(url)}`} target="_blank" rel="noopener noreferrer" aria-label="Share on Facebook" className="txt">f</a>
      <a href={`https://twitter.com/intent/tweet?text=${encodeURIComponent(text)}&url=${encodeURIComponent(url)}`} target="_blank" rel="noopener noreferrer" aria-label="Share on X" className="txt">X</a>
      <a href={`mailto:?subject=${encodeURIComponent(text)}&body=${encodeURIComponent(url)}`} aria-label="Share by email"><Icon name="mail" size={17} /></a>
    </div>
  )
}

// The PDF brochure is made by Laravel from the listing record (B16, DEC-118), in the language shown
const brochureUrl = (p) => `/property/${encodeURIComponent(p.slug)}/brochure.pdf${p.locale && p.locale !== 'en' ? `?lang=${p.locale}` : ''}`

export default function PropertyDetail() {
  const { COMPANY, waLink } = useCompany()
  const { slug } = useParams()
  // The listing comes from the database (F17, B7); its search-engine page is made by Laravel in B14
  const res = useApi(`/properties/${slug}`)
  const p = res.data ? toListing(res.data.property) : null
  const notFound = res.error?.status === 404
  const gone = res.error?.status === 410 // archived or deleted after being listed (B14, DEC-116)
  const { saved, compare, toggleSaved, toggleCompare, addRecent } = useStore()
  usePageTitle(p ? `${p.title} in ${p.area} — ${p.ref}` : gone ? 'This property is no longer listed' : notFound ? 'Property not found' : 'Property', p ? `${p.short} ${txLabel(p.tx)} in ${p.area}, ${p.city}.` : undefined)
  const ref = p?.ref
  const isAvailable = !!p?.available
  useEffect(() => { if (ref && isAvailable) addRecent(ref) }, [ref, isAvailable, addRecent])

  if (res.loading) {
    return <div className="container section" aria-busy="true"><div className="skeleton detail-skeleton" /><p className="sr-only">Loading property…</p></div>
  }
  if (gone) {
    const others = (res.error.data?.similar ?? []).map(toListing)
    return (
      <div className="container section">
        <Empty icon="home" title="This property is no longer listed" text="It has been taken off the market. Here are similar properties, or tell us what you are looking for.">
          <div className="btn-row center"><Link className="btn btn-green" to="/properties">Browse properties</Link><Link className="btn btn-outline" to="/contact">Contact us</Link></div>
        </Empty>
        {others.length > 0 && (
          <section className="similar-gone">
            <h2 className="h-md">Similar properties</h2>
            <div className="grid-3">{others.map((x) => <PropertyCard key={x.ref} p={x} />)}</div>
          </section>
        )}
      </div>
    )
  }
  if (res.error && !notFound) {
    return <div className="container section"><LoadError error={res.error} onRetry={res.reload} title="We could not load this property" /></div>
  }
  if (!p) {
    return (
      <div className="container section">
        <Empty icon="home" title="Property not found" text="This property may have been removed or the link may be incorrect.">
          <Link className="btn btn-green" to="/properties">Browse properties</Link>
        </Empty>
      </div>
    )
  }
  const available = p.available
  const similar = (res.data.similar ?? []).map(toListing)
  const isSaved = saved.includes(p.ref)
  const inCompare = compare.includes(p.ref)
  const waMsg = `Hello Masaki Green Realty, I am interested in ${p.title} (Ref ${p.ref}). Please share more details.`

  return (
    <>
      <div className="detail-top">
        <div className="container">
          <Breadcrumbs items={[['Home', '/'], ['Properties', '/properties'], [p.category, `/properties?cat=${encodeURIComponent(p.category)}`], [p.title]]} />
        </div>
      </div>

      {!available && (
        <div className="container"><div className="status-banner"><Icon name="info" /> <span>This property is <strong>{p.status.toLowerCase()}</strong> and no longer available. See similar properties below, or <Link to="/contact">tell us what you are looking for</Link>.</span></div></div>
      )}

      <section className="section-tight">
        <div className="container">
          <div className="detail-head">
            <div>
              <div className="detail-badges">
                <span className={`badge badge-${p.tx}`}>{txLabel(p.tx)}</span>
                <span className={`badge badge-status s-${p.status.toLowerCase()}`}>{p.status}</span>
                {p.featured && <span className="badge badge-feat"><Icon name="star" size={12} /> Featured</span>}
                {p.isNew && <span className="badge badge-new">New</span>}
              </div>
              <h1>{p.title}</h1>
              <p className="detail-loc"><Icon name="pin" size={17} /> {fullLocation(p)} <span className="dot-sep">·</span> Ref <strong>{p.ref}</strong></p>
            </div>
            <div className="detail-head-actions">
              <button className={`btn btn-outline btn-sm ${isSaved ? 'is-on' : ''}`} onClick={() => toggleSaved(p.ref)} aria-pressed={isSaved}><Icon name="heart" size={16} /> {isSaved ? 'Saved' : 'Save'}</button>
              <button className={`btn btn-outline btn-sm ${inCompare ? 'is-on' : ''}`} onClick={() => toggleCompare(p.ref)} aria-pressed={inCompare}><Icon name="compare" size={16} /> {inCompare ? 'In comparison' : 'Compare'}</button>
              <a className="btn btn-outline btn-sm" href={brochureUrl(p)} download><Icon name="file" size={16} /> Brochure (PDF)</a>
            </div>
          </div>

          <div className="detail-layout">
            <div className="detail-main">
              <Gallery key={p.ref} p={p} />
              {p.imageNote && <p className="illus-note"><Icon name="info" size={14} /> {p.imageNote}</p>}
              <Videos p={p} />

              <div className="spec-bar">
                <div><small>Type</small><strong>{p.category}</strong></div>
                {bedsText(p) && <div><Icon name="bed" /><small>Bedrooms</small><strong>{p.bedsLabel || p.beds}</strong></div>}
                {p.baths != null && <div><Icon name="bath" /><small>Bathrooms</small><strong>{p.baths}</strong></div>}
                {p.size && <div><Icon name="ruler" /><small>{p.sizeText ? 'Unit sizes' : 'Floor area'}</small><strong>{p.sizeText || `${p.size.toLocaleString()} m²`}</strong></div>}
                {p.land && <div><Icon name="map" /><small>Land</small><strong>{sizeLabel({ land: p.land })}</strong></div>}
              </div>

              <div className="detail-block">
                <h2>Overview</h2>
                {p.description.map((d, i) => <p key={i}>{d}</p>)}
                {p.highlights?.length > 0 && (
                  <ul className="highlights">{p.highlights.map((h) => <li key={h}><Icon name="check" size={17} /> {h}</li>)}</ul>
                )}
              </div>

              <div className="detail-block">
                <h2>Specifications</h2>
                <dl className="spec-table">
                  <div><dt>Reference</dt><dd>{p.ref}</dd></div>
                  <div><dt>Property type</dt><dd>{p.category}</dd></div>
                  <div><dt>Transaction</dt><dd>{txLabel(p.tx)}</dd></div>
                  <div><dt>Price</dt><dd>{formatPrice(p)}{rentSuffix(p)}</dd></div>
                  {approxPrice(p) && <div><dt>{p.approx ? `Approx. in ${p.approx.currency}` : 'Other currency'}</dt><dd>{approxPrice(p)}{p.approx && rentSuffix(p)}</dd></div>}
                  {p.unitRate && <div><dt>Rate</dt><dd>{p.unitRate}</dd></div>}
                  <div><dt>Currency</dt><dd>{p.currency === 'TZS' ? 'Tanzanian Shilling (TZS)' : 'US Dollar (USD)'}</dd></div>
                  <div><dt>Price terms</dt><dd>{priceTerms(p)}</dd></div>
                  {bedsText(p) && <div><dt>Bedrooms</dt><dd>{p.bedsLabel || p.beds}</dd></div>}
                  {p.baths != null && <div><dt>Bathrooms</dt><dd>{p.baths}</dd></div>}
                  {p.size && <div><dt>{p.sizeText ? 'Unit sizes' : 'Floor area'}</dt><dd>{p.sizeText || `${p.size.toLocaleString()} m²`}</dd></div>}
                  {p.land && <div><dt>Land size</dt><dd>{p.land.toLocaleString()} m²</dd></div>}
                  {p.floors && <div><dt>Floor / storeys</dt><dd>{p.floors}</dd></div>}
                  <div><dt>Location</dt><dd>{fullLocation(p)}</dd></div>
                  <div><dt>Availability</dt><dd>{p.status}</dd></div>
                  <div><dt>Listed</dt><dd>{fmtDate(p.added)}</dd></div>
                </dl>
              </div>

              <div className="detail-block">
                <h2>Amenities and features</h2>
                <ul className="amen-list">{p.amenities.map((a) => <li key={a}><Icon name="check" size={16} /> {a}</li>)}</ul>
              </div>

              <div className="detail-block">
                <h2>Location</h2>
                <div className="cinfo loc-card">
                  <span className="svc-ico"><Icon name="pin" /></span>
                  <span><small>Area</small><strong>{fullLocation(p)}</strong><span className="loc-note">The exact address is shared on enquiry.</span></span>
                </div>
              </div>

              <div className="detail-block" id="enquire">
                {available ? <EnquiryForm property={p} title="Enquire about this property" /> : (
                  <Empty icon="home" title="This property is no longer available" text="Contact us and we will help you find similar options.">
                    <Link className="btn btn-green" to="/contact">Contact us</Link>
                  </Empty>
                )}
              </div>
            </div>

            <aside className="detail-side">
              <div className="price-card">
                <small>{txLabel(p.tx)} · {p.currency}</small>
                <div className="price-big">{formatPrice(p)}<span>{rentSuffix(p)}</span></div>
                {priceTag(p) && <span className="neg">{priceTag(p)}</span>}
                {approxPrice(p) && <p className="price-approx"><strong>{approxPrice(p)}{p.approx && rentSuffix(p)}</strong>{rateNote(p.approx) && <small>{rateNote(p.approx)}</small>}</p>}
                {p.unitRate && <p className="unit-rate">{p.unitRate}</p>}
                <div className={`status-line s-${p.status.toLowerCase()}`}><span className="sdot" /> {p.status}</div>
                <div className="price-card-actions">
                  {available && <a href="#enquire" onClick={(e) => { e.preventDefault(); document.getElementById('enquire')?.scrollIntoView({ behavior: 'smooth' }) }} className="btn btn-green btn-block">Enquire now</a>}
                  <a href={waLink(waMsg)} target="_blank" rel="noopener noreferrer" className="btn btn-wa btn-block"><Icon name="whatsapp" /> WhatsApp</a>
                  <a href={COMPANY.phoneHref} className="btn btn-outline btn-block"><Icon name="phone" /> {COMPANY.phoneDisplay}</a>
                </div>
                <a className="link-btn brochure-link" href={brochureUrl(p)} download><Icon name="file" size={16} /> Download property brochure (PDF)</a>
                <ShareBox p={p} />
              </div>
              <AgentCard agent={p.agent} />
              <div className="side-note">
                <Icon name="shield" size={20} />
                <p>Quote reference <strong>{p.ref}</strong> when you contact us so we can identify this property straight away.</p>
              </div>
            </aside>
          </div>
        </div>
      </section>

      {similar.length > 0 && (
        <section className="section bg-soft">
          <div className="container">
            <h2 className="h-md">Similar properties</h2>
            <div className="grid-3">{similar.map((s) => <PropertyCard key={s.ref} p={s} />)}</div>
          </div>
        </section>
      )}

      <div className="mobile-cta no-print">
        <a href={waLink(waMsg)} target="_blank" rel="noopener noreferrer" className="btn btn-wa"><Icon name="whatsapp" /> WhatsApp</a>
        <a href={COMPANY.phoneHref} className="btn btn-outline"><Icon name="phone" /> Call</a>
        {available && <a href="#enquire" onClick={(e) => { e.preventDefault(); document.getElementById('enquire')?.scrollIntoView({ behavior: 'smooth' }) }} className="btn btn-green">Enquire</a>}
      </div>

    </>
  )
}
