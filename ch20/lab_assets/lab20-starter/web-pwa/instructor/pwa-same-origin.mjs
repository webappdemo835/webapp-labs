// pwa-same-origin.mjs — ตรวจ PWA แบบ origin เดียว (ขั้น 12 [เสริม]; ผู้สอน/ผู้ตรวจ): รันจากโฟลเดอร์ taskboard-web
// ใช้: PW_PASSWORD=<รหัสสาธิต> node pwa-same-origin.mjs      ตัวแปร: ORIGIN (http://127.0.0.1:8097) PW_CHANNEL (msedge ถ้าไม่มี Chromium ของ Playwright)
// ผลที่ต้องได้ (เป็นข้อเท็จจริงของ Lab นี้เท่านั้น): service worker คุม origin ทั้งหมด, Cache Storage มีเฉพาะเปลือกแอปและ "ไม่มี URL ของ API" ทั้งก่อน/หลังล็อกอิน/ออกจากระบบ,
//   ออฟไลน์แล้ว reload เปิดเปลือกแอปได้ แต่ข้อมูลไม่ออฟไลน์ (ไม่ใช่ "ใช้งานออฟไลน์ได้")
import { chromium } from '@playwright/test'
const O = process.env.ORIGIN ?? 'http://127.0.0.1:8097', PW = process.env.PW_PASSWORD
if (!PW) { console.error('ตั้ง PW_PASSWORD ก่อน'); process.exit(1) }
let bad = 0
const check = (name, ok, extra = '') => { console.log(`${ok ? 'PASS' : 'FAIL'}  ${name}${extra ? ' — ' + extra : ''}`); if (!ok) bad++ }
const browser = await chromium.launch({ channel: process.env.PW_CHANNEL || undefined })
const ctx = await browser.newContext(); const p = await ctx.newPage()
const cacheUrls = () => p.evaluate(async () => { const o = []; for (const k of await caches.keys()) for (const r of await (await caches.open(k)).keys()) o.push(new URL(r.url).pathname); return o })
const text = async () => (await p.evaluate(() => document.body.innerText)).replace(/\s+/g, ' ').slice(0, 90)
const manifest = await (await fetch(`${O}/manifest.webmanifest`)).json()
check('manifest: name/short_name/start_url/scope/display/icons 192+512', !!(manifest.name && manifest.short_name && manifest.start_url && manifest.scope && manifest.display === 'standalone' && manifest.icons?.some((i) => i.sizes === '192x192') && manifest.icons?.some((i) => i.sizes === '512x512')))
const swh = await fetch(`${O}/sw.js`); check('sw.js: Cache-Control no-cache', (swh.headers.get('cache-control') ?? '').includes('no-cache'), swh.headers.get('cache-control') ?? '')
await p.goto(`${O}/login`); await p.waitForLoadState('networkidle')
await p.getByLabel('อีเมล').fill('somying@example.com'); await p.getByLabel('รหัสผ่าน').fill(PW); await p.getByRole('button', { name: 'เข้าสู่ระบบ' }).click()
await p.waitForURL('**/tasks'); await p.waitForLoadState('networkidle')
await p.evaluate(() => navigator.serviceWorker.ready); await p.reload(); await p.waitForLoadState('networkidle')
const reg = await p.evaluate(async () => { const r = await navigator.serviceWorker.getRegistration(); return { scope: r.scope, script: r.active.scriptURL, controller: !!navigator.serviceWorker.controller } })
check('service worker: scope = origin, คุมหน้าแล้ว', reg.scope === `${O}/` && reg.controller, `${reg.scope} ${reg.script.replace(O, '')}`)
let urls = await cacheUrls(); console.log('Cache Storage หลังล็อกอิน:', JSON.stringify(urls))
check('Cache Storage หลังล็อกอิน: ไม่มี URL ของ API/auth/sanctum', !urls.some((u) => /^\/(api|auth|sanctum|broadcasting)\//.test(u)))
await p.goto(`${O}/tasks`); await p.waitForLoadState('networkidle'); console.log('ออนไลน์ /tasks:', await text())
await p.getByRole('button', { name: 'ออกจากระบบ' }).click(); await p.waitForURL('**/login'); await p.waitForLoadState('networkidle')
urls = await cacheUrls(); check('Cache Storage หลังออกจากระบบ: ไม่มี URL ของ API', !urls.some((u) => /^\/(api|auth|sanctum|broadcasting)\//.test(u)))
await ctx.setOffline(true)
await p.reload().catch(() => {}); await p.waitForTimeout(1500)
const off = await text(); console.log('ออฟไลน์ reload:', off)
check('ออฟไลน์ reload: เปลือกแอปเปิดได้ (มี title ของแอป)', (await p.title()).length > 0 && off.length > 0)
await ctx.setOffline(false)
await browser.close()
console.log(bad ? `PWA-CHECK FAILED (${bad})` : 'PWA-CHECK OK'); process.exit(bad ? 1 : 0)
