// Typed locations on the listing form (B21, DEC-124), in a real browser, on desktop and phone.
// Keyboard only for the Location box: type, arrow keys, Enter. Data from scripts/e2e-prepare.sh.
import { test, expect } from '@playwright/test'

const PASSWORD = 'local-test-pass'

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

async function signIn(page, area, email) {
  await page.goto(`/${area}/login`)
  await page.locator('input[name=email]').fill(email)
  await page.locator('input[name=password]').fill(PASSWORD)
  await page.locator('button[type=submit]').click()
  await expect(page).toHaveURL(new RegExp(`/${area}$`))
}

test('agent picks a suggestion and adds a new area with the keyboard; admin reviews it', async ({ page, browser }, info) => {
  const area = `Testarea ${info.project.name} ${Date.now() % 100000}`
  await signIn(page, 'agent', 'test-agent@example.test')
  await page.goto('/agent/listings/create')

  const box = page.getByRole('combobox', { name: 'Location' })
  const suggestions = page.getByRole('listbox', { name: 'Matching locations' })
  await expect(box).toBeVisible()
  await expect(page.locator('#location_id')).toBeHidden() // the plain list stays in the page for sending

  // Pick a saved location: "mas" → Masaki, Dar es Salaam
  await box.focus()
  await page.keyboard.type('mas')
  const firstOption = suggestions.getByRole('option').first()
  await expect(firstOption).toHaveText('Masaki, Dar es Salaam')
  await page.keyboard.press('ArrowDown')
  await expect(firstOption).toHaveAttribute('aria-selected', 'true')
  await page.keyboard.press('Enter')
  await expect(box).toHaveValue('Masaki, Dar es Salaam')
  await expect(page.locator('#location_id')).not.toHaveValue('')
  await expect(suggestions).toBeHidden()

  // Escape closes the list
  await box.fill('')
  await page.keyboard.type('oys')
  await expect(suggestions).toBeVisible()
  await page.keyboard.press('Escape')
  await expect(suggestions).toBeHidden()

  // Add a new area: nothing matches, so the last row offers to add it
  await box.fill('')
  await page.keyboard.type(area)
  const add = suggestions.getByRole('option', { name: `Add "${area}" as a new area` })
  await expect(add).toBeVisible()
  await page.keyboard.press('ArrowUp') // wraps to the last row
  await expect(add).toHaveAttribute('aria-selected', 'true')
  await page.keyboard.press('Enter')
  await expect(page.locator('#new_location_city')).toBeVisible()
  await expect(page.locator('#new_location_city')).toHaveValue('Dar es Salaam')
  await expect(page.locator('#new_location_region')).toHaveValue('Dar es Salaam')
  await expect(page.locator('#location_id')).toHaveValue('')

  await page.locator('#title').fill('Keyboard test house')
  await page.locator('#category_id').selectOption({ label: 'Residential' })
  await page.locator('#price').fill('300000000')
  await page.getByRole('button', { name: /Save draft/ }).click()
  await expect(page.getByText(/Draft MGR-\d+ saved/)).toBeVisible()
  await expect(box).toHaveValue(new RegExp(`^${area}, Dar es Salaam$`)) // the saved listing shows its new location

  // The admin sees it waiting for review and approves it
  const adminCtx = await browser.newContext(info.project.use)
  const admin = await adminCtx.newPage()
  admin.on('pageerror', (e) => info.problems.push(`admin page error: ${e.message}`))
  await signIn(admin, 'admin', 'test-admin@example.test')
  await admin.goto('/admin/lists/locations?show=review')
  const row = admin.locator('tr', { has: admin.locator(`input[name=area][value="${area}"]`) })
  await expect(row).toBeVisible()
  await expect(row.getByText('Amina Juma')).toBeVisible()
  await row.getByRole('button', { name: 'Approve', exact: true }).click()
  await expect(admin.getByText(`${area}, Dar es Salaam approved.`)).toBeVisible()
  await adminCtx.close()
})

test('without JavaScript the plain list and the "add a new area" fields work', async ({ browser }, info) => {
  const ctx = await browser.newContext({ ...info.project.use, javaScriptEnabled: false })
  const page = await ctx.newPage()
  await signIn(page, 'agent', 'test-agent@example.test')
  await page.goto('/agent/listings/create')
  await expect(page.locator('#location_id')).toBeVisible()
  await expect(page.getByText('Not in the list? Add a new area')).toBeVisible()
  await expect(page.locator('#new_location_area')).toBeVisible()
  await ctx.close()
})
