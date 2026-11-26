import { CATEGORY_META, categoryMeta } from '../data/insights'
import Icon from './Icon'

// Branded article cover (F11): brand colours, category icon and name. Replaces the
// drawn illustrations; no photos, so a cover never suggests a specific property.
// From F26a an article may have a cover photo chosen in Admin > Insights; then that is shown.
export default function ArticleCover({ article, large = false }) {
  if (article.cover) {
    return <img className={`acover acover-photo ${large ? 'acover-lg' : ''}`} src={large ? article.cover.url : article.cover.small}
      srcSet={`${article.cover.small} 800w, ${article.cover.url} 1600w`} sizes={large ? '(max-width: 900px) 100vw, 900px' : '(max-width: 700px) 100vw, 400px'}
      alt="" loading="lazy" decoding="async" />
  }
  const meta = categoryMeta(article.category)
  const tone = Object.keys(CATEGORY_META).indexOf(article.category) % 2 ? 'green' : 'navy'
  return (
    <div className={`acover acover-${tone} ${large ? 'acover-lg' : ''}`} aria-hidden="true">
      <span className="acover-ring" />
      <span className="acover-ico"><Icon name={meta.icon} size={large ? 40 : 30} /></span>
      <span className="acover-cat">{article.category}</span>
    </div>
  )
}
