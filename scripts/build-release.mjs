// Copies the React build (dist/) into the Laravel app for release (F15, DEC-047)
// and pre-renders every public page (F16, DEC-027).
// Run through `npm run build:release`, which builds both first. No extra packages.
//
//   dist/index.html        -> backend/resources/spa/index.html (page shell, served by SpaController)
//   pre-rendered pages     -> backend/resources/spa/pages/<address>.html (home: index.html)
//   dist/assets/           -> backend/public/assets/ (replaced each time; long cache)
//   other dist/ files      -> backend/public/ (icons, share image, robots.txt, manifest)
//
// Laravel's own public files (index.php, .htaccess, css/, the logo) are never touched.
import { cpSync, existsSync, mkdirSync, readdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { fileURLToPath, pathToFileURL } from 'node:url'

const root = join(dirname(fileURLToPath(import.meta.url)), '..')
const dist = join(root, 'dist')
const pub = join(root, 'backend', 'public')
const spa = join(root, 'backend', 'resources', 'spa')
const KEEP = new Set(['index.php', '.htaccess', 'css', 'js', 'uploads'])

if (!existsSync(join(dist, 'index.html'))) {
  console.error('dist/index.html not found. Run `npm run build` first.')
  process.exit(1)
}

mkdirSync(spa, { recursive: true })
const shell = readFileSync(join(dist, 'index.html'), 'utf8')
cpSync(join(dist, 'index.html'), join(spa, 'index.html'))

// ---- Pre-render (F16) ----
const ssrEntry = join(root, 'dist-ssr', 'entry-server.js')
if (!existsSync(ssrEntry)) {
  console.error('dist-ssr/entry-server.js not found. Run `npm run build:release`.')
  process.exit(1)
}
const { render, PAGES } = await import(pathToFileURL(ssrEntry).href)
const esc = (t) => String(t).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;')
const SITE = 'https://masakigreenrealty.co.tz'
const pagesDir = join(spa, 'pages')
rmSync(pagesDir, { recursive: true, force: true })
const problems = []
for (const url of PAGES) {
  const { html, head } = render(url)
  const canonical = SITE + (url === '/' ? '/' : url)
  let page = shell
  const swap = (re, to, what) => {
    if (!re.test(page)) problems.push(`${url}: ${what} not found in index.html`)
    page = page.replace(re, to)
  }
  swap(/<title>[^<]*<\/title>/, `<title>${esc(head.title)}</title>`, 'title')
  if (head.description) swap(/(<meta name="description" content=")[^"]*(")/, `$1${esc(head.description)}$2`, 'description')
  swap(/(<link rel="canonical" href=")[^"]*(")/, `$1${canonical}$2`, 'canonical')
  swap(/<div id="root"><\/div>/, `<div id="root">${html}</div>`, 'root')
  // Check: every finished page has its own heading and title
  if (!/<h1[\s>]/.test(html)) problems.push(`${url}: no <h1> in the page`)
  if (!head.title) problems.push(`${url}: no title`)
  if (/not found/i.test(head.title)) problems.push(`${url}: rendered as "not found"`)
  const file = join(pagesDir, (url === '/' ? 'index' : url.slice(1)) + '.html')
  mkdirSync(dirname(file), { recursive: true })
  writeFileSync(file, page)
}
if (problems.length) {
  console.error('Pre-rendering problems:\n- ' + problems.join('\n- '))
  process.exit(1)
}
console.log(`Pre-rendered ${PAGES.length} pages into backend/resources/spa/pages/.`)

rmSync(join(pub, 'assets'), { recursive: true, force: true })
for (const name of readdirSync(dist)) {
  if (name === 'index.html' || name === '.htaccess' || KEEP.has(name)) continue
  cpSync(join(dist, name), join(pub, name), { recursive: true })
}

writeFileSync(join(pub, 'assets', '.htaccess'), `# Built files: names change when content changes, so browsers may keep them a year (F15)
<IfModule mod_headers.c>
    Header set Cache-Control "public, max-age=31536000, immutable"
</IfModule>
`)

console.log('Frontend copied into backend/ (resources/spa/index.html and public/).')

// ---- No sample content in a release (F25, review item 13) ----
// Fails the build if the old sample listings, their badges, the preview banner or the
// brochure "demonstration" note come back into the built site.
const FORBIDDEN = [/SMP-\d/, /Sample listing/i, /demobar/i, /sample listing/i, /Demonstration: the live website/]
const builtFiles = []
const walk = (dir) => {
  for (const name of readdirSync(dir, { withFileTypes: true })) {
    const p = join(dir, name.name)
    if (name.isDirectory()) walk(p)
    else if (/\.(js|css|html)$/.test(name.name)) builtFiles.push(p)
  }
}
walk(join(pub, 'assets'))
walk(spa)
const found = []
for (const file of builtFiles) {
  const text = readFileSync(file, 'utf8')
  for (const re of FORBIDDEN) if (re.test(text)) found.push(`${file.replace(root + '/', '')}: ${re}`)
}
if (found.length) {
  console.error('Sample content found in the release:\n- ' + found.join('\n- '))
  process.exit(1)
}
console.log(`Checked ${builtFiles.length} built files: no sample content.`)
