import { request as pwRequest } from '@playwright/test'
import { expect, test } from './fixtures.ts'
import { WEB } from './env.ts'

// app shell ใช้ร่วมทุก route: ต้องไม่มี noindex ในไฟล์ต้นทาง; noindex ตั้งด้วย JavaScript หลัง routing เฉพาะหน้าที่ไม่ต้องเข้าดัชนี
const robots = (page: import('@playwright/test').Page) => page.locator('meta[name="robots"]')

test.describe('SEO ของ SPA: app shell และ noindex', () => {
  test('HTML ดิบของ shell ไม่มี <meta name="robots">', async () => {
    const ctx = await pwRequest.newContext()
    const html = await (await ctx.get(`${WEB}/`)).text()
    expect(html).not.toMatch(/name=["']robots["']/i)
    expect(html).not.toMatch(/noindex/i)
    await ctx.dispose()
  })

  test('เปิด /about ตรง ๆ → ไม่มี noindex; title/description/canonical/OG/JSON-LD ถูก head ของเอกสาร', async ({ page }) => {
    await page.goto('/about')
    await expect(page.getByRole('heading', { name: 'เกี่ยวกับ taskboard', level: 1 })).toBeVisible()
    await expect(robots(page)).toHaveCount(0)
    await expect(page).toHaveTitle('เกี่ยวกับ taskboard')
    await expect(page.locator('head title')).toHaveCount(1) // ไม่มี <title> ซ้ำ
    await expect(page.locator('head meta[name="description"]')).toHaveAttribute('content', /taskboard/)
    await expect(page.locator('head link[rel="canonical"]')).toHaveAttribute('href', 'https://example.com/about')
    await expect(page.locator('head meta[property="og:title"]')).toHaveAttribute('content', 'เกี่ยวกับ taskboard')
    const ld = JSON.parse((await page.locator('script[type="application/ld+json"]').first().textContent()) ?? '{}') as { '@graph': { '@type': string }[] }
    expect(ld['@graph'].map((n) => n['@type']).sort()).toEqual(['Organization', 'WebSite'])
    await expect(page.getByRole('main')).toHaveCount(1)
  })

  test('นำทางจากหน้า login (มี noindex) ไป /about → noindex ไม่ค้าง', async ({ page }) => {
    await page.goto('/login')
    await expect(robots(page)).toHaveAttribute('content', 'noindex')
    await page.getByRole('link', { name: 'เกี่ยวกับ' }).click()
    await expect(page.getByRole('heading', { name: 'เกี่ยวกับ taskboard', level: 1 })).toBeVisible()
    await expect(robots(page)).toHaveCount(0)
  })

  test('นำทางจากหน้า 404 (soft 404 + noindex) ไป /about → noindex ไม่ค้าง; 404 ตอบ HTTP 200', async ({ page }) => {
    const res = await page.goto('/no-such-page')
    expect(res?.status()).toBe(200)
    await expect(page.getByRole('heading', { name: 'ไม่พบหน้านี้' })).toBeVisible()
    await expect(robots(page)).toHaveAttribute('content', 'noindex')
    await page.getByRole('link', { name: 'เกี่ยวกับ' }).click()
    await expect(page.getByRole('heading', { name: 'เกี่ยวกับ taskboard', level: 1 })).toBeVisible()
    await expect(robots(page)).toHaveCount(0)
  })

  test('robots.txt และ sitemap.xml ตอบได้ (ตัวอย่างรูปแบบ URL ด้วย example.com)', async () => {
    const ctx = await pwRequest.newContext()
    const robotsTxt = await ctx.get(`${WEB}/robots.txt`)
    expect(robotsTxt.status()).toBe(200)
    expect(await robotsTxt.text()).toContain('Sitemap: https://example.com/sitemap.xml')
    const sitemap = await ctx.get(`${WEB}/sitemap.xml`)
    expect(sitemap.status()).toBe(200)
    expect(await sitemap.text()).toContain('<loc>https://example.com/about</loc>')
    await ctx.dispose()
  })
})
