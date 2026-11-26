import Icon from './Icon'

/** Shown when listings can't be loaded (F17): a plain message and a "Try again" button. */
export function LoadError({ error, onRetry, title = 'We could not load the properties' }) {
  return (
    <div className="empty api-error" role="alert">
      <div className="empty-icon"><Icon name="info" size={28} /></div>
      <h3>{title}</h3>
      <p>{error?.message || 'Please try again in a moment.'}</p>
      <button className="btn btn-green" onClick={onRetry}>Try again</button>
    </div>
  )
}

/** Grey placeholder cards while listings load. */
export function CardSkeletons({ n = 4, className = 'grid-2' }) {
  return <div className={`${className} skeletons`} aria-busy="true" aria-label="Loading properties">{Array.from({ length: n }, (_, i) => <div key={i} className="skeleton" />)}</div>
}
