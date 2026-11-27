// Visitor journeys on the website, in a real browser, on desktop and phone (B19, DEC-121).
// The data comes from scripts/e2e-prepare.sh: the 8 real listings, the current content, test accounts.
import { test, expect } from '@playwright/test'

const RENTAL = '/property/furnished-5-bedroom-house-with-pool-madale-mgr-0001'
const unique = () => `${Date.now()}${Math.floor(Math.random() * 1000)}`

// Every page: no script errors and nothing blocked by the content security policy (B18)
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

test('home page shows the company and featured listings', async ({ page }) => {
  await page.goto('/')
  await expect(page).toHaveTitle(/Masaki Green Realty/)
  await expect(page.locator('a[href^="/property/"][aria-label^="View"]').first()).toBeVisible()
  await expect(page.getByText('+255 657 633 698').first()).toBeAttached()
})

test('no sample content is left on the site (F25)', async ({ page }) => {
  for (const path of ['/', '/properties', '/services', '/about', RENTAL]) {
    await page.goto(path)
    await expect(page.locator('main').first()).toBeVisible()
    const text = await page.locator('body').innerText()
    expect(text, path).not.toMatch(/Sample listing|SMP-\d|preview of the new website/i)
  }
  // the decorative photos kept on Home, Services and About still load (scroll so lazy ones load too)
  for (const path of ['/', '/services', '/about']) {
    await page.goto(path)
    const height = await page.evaluate(() => document.body.scrollHeight)
    for (let y = 0; y <= height; y += 500) await page.evaluate((yy) => window.scrollTo(0, yy), y)
    await expect.poll(() => page.locator('img').evaluateAll((imgs) => imgs.filter((i) => !i.complete || i.naturalWidth === 0).map((i) => i.currentSrc || i.src)), { message: path }).toEqual([])
  }
})

test('search: filter by rent shows only rentals, and the address keeps the filter', async ({ page, isMobile }) => {
  await page.goto('/properties')
  await expect(page.locator('a[href^="/property/"][aria-label^="View"]').first()).toBeVisible()
  const all = await page.locator('a[href^="/property/"][aria-label^="View"]').count()
  expect(all).toBeGreaterThan(1)
  await page.goto('/properties?tx=rent')
  await expect(page.locator('a[href^="/property/"][aria-label^="View"]').first()).toBeVisible()
  const rentals = await page.locator('a[href^="/property/"][aria-label^="View"]').count()
  expect(rentals).toBeGreaterThan(0)
  expect(rentals).toBeLessThan(all)
  await expect(page.getByText('/ month').first()).toBeVisible()
  if (!isMobile) {
    // a word search narrows the list
    await page.goto('/properties?q=MGR-0002')
    await expect(page.locator('a[href^="/property/"][aria-label^="View"]')).toHaveCount(1)
  }
})

test('property page shows both currencies, the agent or company, and the brochure', async ({ page, isMobile }) => {
  await page.goto(RENTAL)
  await expect(page.getByRole('heading', { level: 1 })).toContainText('Furnished 5-Bedroom House')
  await expect(page.getByText('USD 2,000').first()).toBeVisible()
  await expect(page.getByText(/≈ TZS 5,200,000/).first()).toBeVisible() // rate 2,600 from the test data
  await expect(page.getByText(/listed price is the official one/).first()).toBeVisible()
  const brochure = page.locator('a[href$="/brochure.pdf"]').first()
  await expect(brochure).toBeAttached()
  if (!isMobile) {
    const [dl] = await Promise.all([page.waitForEvent('download'), brochure.click()])
    expect(dl.suggestedFilename()).toBe('MGR-0001-brochure.pdf')
  }
})

test('an unknown listing shows "not found"', async ({ page }) => {
  const res = await page.goto('/property/no-such-listing-mgr-9999')
  expect(res.status()).toBe(404)
  await expect(page.getByText(/not found|isn.t available|no longer/i).first()).toBeVisible()
})

test('enquiry from a property page is received', async ({ page }) => {
  await page.goto(RENTAL)
  await page.getByLabel('Full name *').first().fill('Browser Test Visitor')
  await page.getByLabel('Email').first().fill(`visitor${unique()}@example.test`)
  await page.getByLabel('Message *').first().fill('Is this house still available next month? Browser test.')
  await page.locator('form').filter({ has: page.getByLabel('Message *') }).first().locator('input[type=checkbox]').last().check()
  await page.getByRole('button', { name: 'Send enquiry' }).first().click()
  await expect(page.getByText('Thank you, your enquiry has been received')).toBeVisible()
})

test('the enquiry form explains what is missing', async ({ page }) => {
  await page.goto('/contact')
  await page.getByRole('button', { name: 'Send enquiry' }).first().click()
  await expect(page.locator('[aria-invalid="true"]').first()).toBeVisible()
  await expect(page.getByText('Thank you, your enquiry has been received')).toHaveCount(0)
})

test('save and compare two listings', async ({ page }) => {
  for (const slug of [RENTAL, '/property/5-bedroom-all-en-suite-house-mbezi-beach-mgr-0002']) {
    await page.goto(slug)
    await page.getByRole('button', { name: /^Compare$/ }).first().click()
  }
  await page.goto('/compare')
  await expect(page.getByText('MGR-0001').first()).toBeVisible()
  await expect(page.getByText('MGR-0002').first()).toBeVisible()
  await page.goto(RENTAL)
  await page.getByRole('button', { name: /^Save$/ }).first().click()
  await expect(page.getByRole('button', { name: /^Saved$/ }).first()).toBeVisible()
})

test('newsletter sign-up asks to confirm by email', async ({ page }) => {
  await page.goto('/')
  const form = page.locator('form.newsletter').first()
  await form.getByPlaceholder('Your email address').fill(`reader${unique()}@example.test`)
  await form.locator('input[type=checkbox]').check()
  await form.getByRole('button', { name: 'Subscribe' }).click()
  await expect(form.getByRole('status')).toBeVisible()
  await expect(form.getByRole('status')).not.toHaveClass(/err/)
})

test('client sign-in and sign-out', async ({ page }) => {
  await page.goto('/account/login')
  await page.locator('#acc-email').fill('test-client@example.test')
  await page.locator('#acc-password').fill('local-test-pass')
  await page.getByRole('button', { name: 'Sign in' }).click()
  await expect(page.locator('#acc-name')).toHaveValue('Test Client')
  // a wrong password is refused with a message
  await page.context().clearCookies()
  await page.goto('/account/login')
  await page.locator('#acc-email').fill('test-client@example.test')
  await page.locator('#acc-password').fill('not-the-password')
  await page.getByRole('button', { name: 'Sign in' }).click()
  await expect(page.locator('[role=alert], .field-err, .acc-note.err').first()).toBeVisible()
})

test('creating an account asks to confirm the email', async ({ page }) => {
  await page.goto('/account/register')
  await page.locator('#acc-name').fill('New Browser Client')
  await page.locator('#acc-email').fill(`client${unique()}@example.test`)
  await page.locator('#acc-password').fill('a-strong-pass-123')
  await page.locator('#acc-password_confirmation').fill('a-strong-pass-123')
  await page.locator('form').filter({ has: page.locator('#acc-name') }).locator('input[type=checkbox]').check()
  await page.getByRole('button', { name: /Create account/ }).click()
  await expect(page.getByRole('status').first()).toContainText(/Confirm your email address/)
})

test('agent application with a photo is received', async ({ page }) => {
  await page.goto('/become-an-agent')
  await page.locator('#ag-name').fill('Browser Test Agent')
  await page.locator('#ag-email').fill(`agent${unique()}@example.test`)
  await page.locator('#ag-phone').fill('+255 711 222 333')
  await page.locator('#ag-photo').setInputFiles({
    name: 'me.png',
    mimeType: 'image/png',
    // a 1x1 PNG is enough to test the upload path
    buffer: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64'),
  })
  await page.locator('form').filter({ has: page.locator('#ag-name') }).locator('input[type=checkbox]').check()
  await page.getByRole('button', { name: /Send application/ }).click()
  await expect(page.getByText(/Thank you for applying|photo/i).first()).toBeVisible()
})

test('Insights, FAQ and the legal pages show their content', async ({ page }) => {
  await page.goto('/insights')
  await page.locator('a[href^="/insights/"]').first().click()
  await expect(page.getByRole('heading', { level: 1 })).toBeVisible()
  await page.goto('/faq')
  await expect(page.locator('.accordion button, .accordion summary').first()).toBeVisible()
  await page.goto('/privacy')
  await expect(page.getByRole('heading', { name: 'Privacy Policy' }).first()).toBeVisible()
})

test('staff sign-in reaches the admin home', async ({ page }) => {
  await page.goto('/admin/login')
  await page.locator('input[name=email]').fill('test-super@example.test')
  await page.locator('input[name=password]').fill('local-test-pass')
  await page.locator('button[type=submit]').click()
  await expect(page.getByRole('heading', { name: /Welcome/ })).toBeVisible()
  await expect(page.getByText('Site health')).toBeVisible()
})
