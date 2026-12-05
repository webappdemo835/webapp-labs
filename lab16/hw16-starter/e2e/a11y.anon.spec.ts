import AxeBuilder from '@axe-core/playwright'
import { expect, test } from './fixtures.ts'

test('axe: หน้า login ไม่มี violation ระดับ serious/critical', async ({ page, loginPage }) => {
  await loginPage.goto()
  const { violations } = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag22aa']).analyze()
  expect(violations.filter((v) => v.impact === 'serious' || v.impact === 'critical').map((v) => v.id)).toEqual([])
})

test('axe: หน้าสาธารณะ /about', async ({ page }) => {
  await page.goto('/about')
  await expect(page.getByRole('heading', { level: 1 })).toBeVisible()
  const { violations } = await new AxeBuilder({ page }).analyze()
  expect(violations.filter((v) => v.impact === 'serious' || v.impact === 'critical').map((v) => v.id)).toEqual([])
})
