import { CATEGORY_META } from '../data/articles'
import Icon from './Icon'

// Branded article cover (F11): brand colours, category icon and name. Replaces the
// drawn illustrations; no photos, so a cover never suggests a specific property.
export default function ArticleCover({ article, large = false }) {
  const meta = CATEGORY_META[article.category] || { icon: 'file' }
  const tone = Object.keys(CATEGORY_META).indexOf(article.category) % 2 ? 'green' : 'navy'
  return (
    <div className={`acover acover-${tone} ${large ? 'acover-lg' : ''}`} aria-hidden="true">
      <span className="acover-ring" />
      <span className="acover-ico"><Icon name={meta.icon} size={large ? 40 : 30} /></span>
      <span className="acover-cat">{article.category}</span>
    </div>
  )
}
