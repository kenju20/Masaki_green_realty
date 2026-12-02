import { useCallback, useEffect, useRef, useState } from 'react'
import { Link } from 'react-router-dom'
import Icon from './Icon'
import PropertyImage from './PropertyImage'

/*
  Photo carousel on a listing card (DEC-125). Visitors browse a listing's photos without
  opening it: swipe (phones), arrows (computers), and it moves on by itself every few seconds
  while the card is on screen.
  - Swiping is the browser's own scrolling with scroll-snap, so it feels native and needs no package.
  - Auto-advance stops for good once the visitor touches the arrows or swipes, pauses while the
    pointer is over the card or the tab is hidden, and is off when "reduce motion" is set.
  - Photos load one ahead of the one shown, so a card does not download all its photos at once.
*/
export const CARD_AUTOPLAY_MS = 4000

const reducedMotion = () => typeof window !== 'undefined' && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches

export default function CardPhotos({ p, children }) {
  const photos = p.gallery
  const n = photos.length
  const track = useRef(null)
  const [i, setI] = useState(0)
  const [upto, setUpto] = useState(1) // highest photo index allowed to load
  const [visible, setVisible] = useState(false)
  const [hover, setHover] = useState(false)
  const [stopped, setStopped] = useState(false) // the visitor took over
  const alt = `${p.title} in ${p.area}`

  const go = useCallback((to, smooth = true) => {
    const el = track.current
    if (!el || n < 2) return
    const k = (to + n) % n
    setUpto((u) => Math.max(u, Math.min(n - 1, k + 1)))
    el.scrollTo({ left: k * el.clientWidth, behavior: smooth && !reducedMotion() ? 'smooth' : 'auto' })
  }, [n])

  // Which photo is showing follows the scroll position (swipe, arrows or auto-advance)
  const onScroll = () => {
    const el = track.current
    if (!el || !el.clientWidth) return
    const k = Math.round(el.scrollLeft / el.clientWidth)
    if (k !== i) { setI(k); setUpto((u) => Math.max(u, Math.min(n - 1, k + 1))) }
  }

  // Only cards on screen move
  useEffect(() => {
    const el = track.current
    if (!el || n < 2 || typeof IntersectionObserver === 'undefined') return
    const io = new IntersectionObserver(([e]) => setVisible(e.isIntersecting && e.intersectionRatio >= 0.6), { threshold: [0, 0.6, 1] })
    io.observe(el)
    return () => io.disconnect()
  }, [n])

  useEffect(() => {
    if (n < 2 || stopped || hover || !visible || reducedMotion()) return
    // A small random offset so a page of cards does not change all at the same moment
    const t = setTimeout(() => { if (!document.hidden) go(i + 1) }, CARD_AUTOPLAY_MS + Math.floor(Math.random() * 600))
    return () => clearTimeout(t)
  }, [i, n, stopped, hover, visible, go])

  // The visitor uses the arrows: no more auto-advance on this card
  const step = (d) => (e) => { e.preventDefault(); e.stopPropagation(); setStopped(true); go(i + d) }
  const prev = step(-1)
  const next = step(1)

  return (
    <div className="pcard-media" onMouseEnter={() => setHover(true)} onMouseLeave={() => setHover(false)}>
      <Link to={`/property/${p.slug}`} className="pcard-track" ref={track} onScroll={onScroll} aria-label={`View ${p.title}`}
        onTouchStart={() => setStopped(true)} onWheel={(e) => { if (Math.abs(e.deltaX) > Math.abs(e.deltaY)) setStopped(true) }} draggable={false}>
        {photos.map((g, k) => (
          <div className="pcard-slide" key={k} aria-hidden={k !== i}>
            {k <= upto ? <PropertyImage img={g} alt={k === 0 ? alt : `${alt}, photo ${k + 1}`} label={false} eager={k === 0 ? undefined : true} /> : <span className="pcard-slide-wait" />}
          </div>
        ))}
      </Link>
      {children}
      {n > 1 && <>
        <button type="button" className="pcard-nav prev" onClick={prev} aria-label="Previous photo"><Icon name="left" size={18} /></button>
        <button type="button" className="pcard-nav next" onClick={next} aria-label="Next photo"><Icon name="right" size={18} /></button>
        <span className="pcard-dots" aria-hidden="true">
          {photos.slice(0, Math.min(n, 10)).map((_, k) => <span key={k} className={k === i ? 'on' : ''} />)}
        </span>
      </>}
    </div>
  )
}
