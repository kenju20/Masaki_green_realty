import { useCallback, useEffect, useRef, useState } from 'react'
import { Link } from 'react-router-dom'
import Icon from './Icon'
import PropertyImage from './PropertyImage'

/*
  Photo carousel on a listing card (B22, DEC-125): visitors browse a listing's photos without
  opening it.
  - Swipe on phones: the browser's own horizontal scrolling with scroll-snap (no package).
  - Arrows on computers (shown on hover or focus, always on touch screens); dots show the photo.
  - Moves to the next photo every 4 seconds while the card is at least 60% on screen and the tab
    is visible, with a small random offset per card. Pauses while the pointer is over the card,
    stops for good on that card once the visitor uses the arrows or swipes, and is off when the
    device asks for reduced motion. Loops back to the first photo.
  - Only the photo shown and the next one load; the rest load as the visitor reaches them.
  - Tapping the photo opens the listing; the arrows don't.
*/
export const CARD_AUTOPLAY_MS = 4000

const reducedMotion = () => typeof window !== 'undefined' && !!window.matchMedia?.('(prefers-reduced-motion: reduce)').matches

export default function CardPhotos({ p, children }) {
  const photos = p.gallery
  const n = photos.length
  const wrap = useRef(null)
  const track = useRef(null)
  const [i, setI] = useState(0)
  const [upto, setUpto] = useState(0) // photos up to this index may load
  const [onScreen, setOnScreen] = useState(false) // at least 60% visible
  const [tabVisible, setTabVisible] = useState(true)
  const [hover, setHover] = useState(false)
  const [stopped, setStopped] = useState(false) // the visitor took over
  const [offset] = useState(() => Math.floor(Math.random() * 800))
  const alt = `${p.title} in ${p.area}`

  const allow = useCallback((k) => setUpto((u) => Math.max(u, Math.min(n - 1, k + 1))), [n])

  const go = useCallback((to) => {
    const el = track.current
    if (!el || n < 2) return
    const k = (to + n) % n
    allow(k)
    el.scrollTo({ left: k * el.clientWidth, behavior: reducedMotion() ? 'auto' : 'smooth' })
  }, [n, allow])

  // The photo shown follows the scroll position (swipe, arrows or auto-advance)
  const onScroll = () => {
    const el = track.current
    if (!el || !el.clientWidth) return
    const k = Math.min(n - 1, Math.max(0, Math.round(el.scrollLeft / el.clientWidth)))
    if (k !== i) { setI(k); allow(k) }
  }

  // Near the screen: load the next photo. At least 60% on screen: auto-advance may run.
  useEffect(() => {
    const el = wrap.current
    if (!el || n < 2 || typeof IntersectionObserver === 'undefined') return
    const io = new IntersectionObserver(([e]) => {
      if (e.isIntersecting) allow(0)
      setOnScreen(e.isIntersecting && e.intersectionRatio >= 0.6)
    }, { threshold: [0, 0.6, 1] })
    io.observe(el)
    return () => io.disconnect()
  }, [n, allow])

  useEffect(() => {
    const on = () => setTabVisible(!document.hidden)
    document.addEventListener('visibilitychange', on)
    return () => document.removeEventListener('visibilitychange', on)
  }, [])

  // Pause while the pointer is anywhere over the card
  useEffect(() => {
    const card = wrap.current?.closest('.pcard') ?? wrap.current
    if (!card || n < 2) return
    const enter = () => setHover(true)
    const leave = () => setHover(false)
    card.addEventListener('mouseenter', enter)
    card.addEventListener('mouseleave', leave)
    return () => { card.removeEventListener('mouseenter', enter); card.removeEventListener('mouseleave', leave) }
  }, [n])

  useEffect(() => {
    if (n < 2 || stopped || hover || !onScreen || !tabVisible || reducedMotion()) return
    const t = setTimeout(() => go(i + 1), CARD_AUTOPLAY_MS + offset)
    return () => clearTimeout(t)
  }, [i, n, stopped, hover, onScreen, tabVisible, offset, go])

  const step = (d) => (e) => { e.preventDefault(); e.stopPropagation(); setStopped(true); go(i + d) }
  const stop = () => setStopped(true)

  return (
    <div className="pcard-media" ref={wrap}>
      <Link to={`/property/${p.slug}`} className="pcard-track" ref={track} onScroll={onScroll} aria-label={`View ${p.title}`} draggable={false}
        onTouchMove={stop} onWheel={(e) => { if (Math.abs(e.deltaX) > Math.abs(e.deltaY)) stop() }}
        onKeyDown={(e) => { if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') stop() }}>
        {photos.map((g, k) => (
          <div className="pcard-slide" key={k} aria-hidden={k !== i}>
            {k <= upto
              ? <PropertyImage img={g} alt={k === 0 ? alt : `${alt}, photo ${k + 1}`} label={false} eager={k > 0} />
              : <span className="pcard-slide-wait" />}
          </div>
        ))}
      </Link>
      {children}
      {n > 1 && <>
        <button type="button" className="pcard-nav prev" onClick={step(-1)} aria-label="Previous photo"><Icon name="left" size={18} /></button>
        <button type="button" className="pcard-nav next" onClick={step(1)} aria-label="Next photo"><Icon name="right" size={18} /></button>
        <span className="pcard-dots" aria-hidden="true">
          {photos.map((_, k) => <span key={k} className={k === i ? 'on' : ''} />)}
        </span>
      </>}
    </div>
  )
}
