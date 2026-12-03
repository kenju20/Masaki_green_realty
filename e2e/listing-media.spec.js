// Listing videos, upload checks and progress, card photo carousel (B22, DEC-125), in a real
// browser on desktop and phone. Data from scripts/e2e-prepare.sh (the 8 real listings).
import { test, expect } from '@playwright/test'
import fs from 'node:fs'
import os from 'node:os'
import path from 'node:path'

const PASSWORD = 'local-test-pass'
const LISTING = 'Furnished 5-Bedroom House' // MGR-0001
const PUBLIC_PAGE = '/property/furnished-5-bedroom-house-with-pool-madale-mgr-0001'
const TOUR = path.join(import.meta.dirname, 'fixtures', 'tour.mp4') // 1 second, H.264, 2 KB

// No script errors and nothing blocked by the content security policy (B18)
test.beforeEach(async ({ page }, info) => {
  info.problems = []
  page.on('pageerror', (e) => info.problems.push(`page error: ${e.message}`))
  page.on('console', (m) => {
    if (/Content Security Policy|Refused to/i.test(m.text())) info.problems.push(`blocked: ${m.text()}`)
  })
})
// eslint-disable-next-line no-empty-pattern -- Playwright needs the object form even when no fixture is used
test.afterEach(async ({}, info) => {
  expect(info.problems, 'script errors or blocked content').toEqual([])
})

test('staff video upload: wrong type and too big are caught before sending; a small MP4 uploads with progress and plays on the property page', async ({ page }) => {
  page.on('dialog', (d) => d.accept()) // "Delete this video?" at the end
  await page.goto('/admin/login')
  await page.locator('input[name=email]').fill('test-admin@example.test')
  await page.locator('input[name=password]').fill(PASSWORD)
  await page.locator('button[type=submit]').click()
  await expect(page).toHaveURL(/\/admin$/)
  await page.goto('/admin/listings')
  await page.getByRole('link', { name: /^Published/ }).click()
  await page.getByRole('link', { name: new RegExp(LISTING) }).first().click()

  const form = page.locator('form[data-upload="video"]')
  const button = form.getByRole('button', { name: 'Upload video' })
  const problems = page.locator('.upload-status [role=alert]').last()
  await expect(page.locator('#videos .upload-progress')).toBeHidden() // only while sending

  // A PDF: not a supported file, button greyed out
  await form.locator('input[type=file]').setInputFiles({ name: 'brochure.pdf', mimeType: 'application/pdf', buffer: Buffer.from('%PDF-1.4') })
  await expect(problems).toHaveText('"brochure.pdf" is not a supported file. Use MP4, WebM or MOV.')
  await expect(button).toBeDisabled()

  // Over 100 MB: the size and the limit are named
  const big = path.join(os.tmpdir(), 'walkthrough.mp4')
  fs.closeSync(fs.openSync(big, 'w'))
  fs.truncateSync(big, 140 * 1024 * 1024)
  await form.locator('input[type=file]').setInputFiles(big)
  // (100 MB, or lower when this computer's PHP upload limit is lower: the form carries the real limit)
  await expect(problems).toHaveText(/^"walkthrough\.mp4" is 140 MB\. The limit is [\d.]+ MB per video\. Try a shorter video, or export it at a lower quality \(for example 1080p\)\.$/)
  await expect(button).toBeDisabled()
  fs.unlinkSync(big)

  // A small MP4: progress bar, then the page reloads with "Video added."
  await form.locator('input[type=file]').setInputFiles(TOUR)
  await expect(problems).toHaveText('')
  await expect(button).toBeEnabled()
  await form.locator('input[name=caption]').fill('Garden walk-through')
  // Hold the server's answer a moment so the progress bar can be seen (the test file is tiny)
  await page.route('**/videos', async (route) => { await new Promise((r) => setTimeout(r, 1500)); await route.continue() })
  await button.click()
  await expect(page.locator('#videos .upload-progress')).toBeVisible()
  await expect(page.locator('#videos .upload-progress-label')).toHaveText(/Uploading the video… \d+%|Saving the video…/)
  await expect(button).toBeDisabled()
  await expect(page.getByText('Video added.')).toBeVisible()
  await expect(page.getByText('Garden walk-through').first()).toBeVisible()

  // The public property page shows the video under the photos, and it plays
  const visitor = await page.context().browser().newPage()
  await visitor.goto(PUBLIC_PAGE)
  await expect(visitor.getByRole('heading', { name: 'Video', exact: true })).toBeVisible()
  const video = visitor.locator('.detail-video video').first()
  await expect(video).toHaveAttribute('src', /\/uploads\/properties\/.+\.mp4$/)
  await expect(visitor.getByText('Garden walk-through')).toBeVisible()
  await expect.poll(() => video.evaluate((v) => v.readyState), { timeout: 10_000 }).toBeGreaterThanOrEqual(1)
  expect(await video.evaluate((v) => v.duration)).toBeGreaterThan(0.5)
  await expect(visitor.getByText("This browser can't play this video here.")).toHaveCount(0)
  await visitor.close()

  // Tidy up so the test can run again
  await page.locator('.video-row', { hasText: 'Garden walk-through' }).getByRole('button', { name: 'Delete video' }).click()
  await expect(page.getByText('Video deleted.')).toBeVisible()
})

test('listing cards: photos move on by themselves; the arrow or a swipe changes the photo without opening the listing', async ({ page, isMobile }) => {
  await page.goto('/properties')
  const card = page.locator('.pcard').filter({ has: page.locator('.pcard-dots span:nth-child(2)') }).first()
  await card.evaluate((el) => el.scrollIntoView({ block: 'center', behavior: 'instant' })) // at least 60% on screen
  const dots = card.locator('.pcard-dots span')
  const shown = () => dots.evaluateAll((d) => d.findIndex((x) => x.classList.contains('on')))
  expect(await shown()).toBe(0)

  // Auto-advance after about 4 seconds (plus the small random offset)
  await expect.poll(shown, { timeout: 7_000, intervals: [500] }).toBe(1)

  const url = page.url()
  if (isMobile) {
    // A real finger swipe from right to left across the photo
    const box = await card.locator('.pcard-track').boundingBox()
    const y = box.y + box.height / 2
    const cdp = await page.context().newCDPSession(page)
    const touch = (type, x) => cdp.send('Input.dispatchTouchEvent', { type, touchPoints: x == null ? [] : [{ x, y }] })
    await touch('touchStart', box.x + box.width * 0.85)
    for (let k = 1; k <= 8; k++) await touch('touchMove', box.x + box.width * (0.85 - k * 0.09))
    await touch('touchEnd')
    await expect.poll(shown).toBe(2)
  } else {
    await card.hover()
    await card.getByRole('button', { name: 'Next photo' }).click()
    await expect.poll(shown).toBe(2)
    await card.getByRole('button', { name: 'Previous photo' }).click()
    await expect.poll(shown).toBe(1)
  }
  expect(page.url()).toBe(url) // the arrows and swiping don't open the listing

  // Used by the visitor: no more auto-advance on this card
  const now = await shown()
  await page.mouse.move(0, 0)
  await page.waitForTimeout(5_500)
  expect(await shown()).toBe(now)

  // Tapping the photo still opens the listing
  await card.locator('.pcard-track').click()
  await expect(page).toHaveURL(/\/property\//)
})
