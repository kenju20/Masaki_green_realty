// Copies the React build (dist/) into the Laravel app for release (F15, DEC-047).
// Run through `npm run build:release`, which builds first. No extra packages.
//
//   dist/index.html        -> backend/resources/spa/index.html (served by SpaController)
//   dist/assets/           -> backend/public/assets/ (replaced each time; long cache)
//   other dist/ files      -> backend/public/ (icons, share image, robots.txt, manifest)
//
// Laravel's own public files (index.php, .htaccess, css/, the logo) are never touched.
import { cpSync, existsSync, mkdirSync, readdirSync, rmSync, writeFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { fileURLToPath } from 'node:url'

const root = join(dirname(fileURLToPath(import.meta.url)), '..')
const dist = join(root, 'dist')
const pub = join(root, 'backend', 'public')
const spa = join(root, 'backend', 'resources', 'spa')
const KEEP = new Set(['index.php', '.htaccess', 'css', 'uploads'])

if (!existsSync(join(dist, 'index.html'))) {
  console.error('dist/index.html not found. Run `npm run build` first.')
  process.exit(1)
}

mkdirSync(spa, { recursive: true })
cpSync(join(dist, 'index.html'), join(spa, 'index.html'))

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
