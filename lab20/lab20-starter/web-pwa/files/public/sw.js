// service worker ขั้นต่ำของ Lab 20 (ขั้น 12 [เสริม]): แคช "เปลือกแอป" เท่านั้น — หน้า HTML '/' และไฟล์ /assets/* ที่มีแฮชในชื่อ
// ไม่แคชข้อมูลของ API: ข้อมูลที่ล็อกอินแล้วห้ามค้างในแคชของเบราว์เซอร์ (เมื่อ deploy origin เดียว /api, /auth, /sanctum เป็น same-origin GET ด้วย จึงยกเว้นชัดเจน)
const PREFIX = 'taskboard-shell-' // ขึ้นต้นชื่อแคชของแอปนี้ ลบเฉพาะแคชที่ขึ้นต้นด้วยคำนี้ (origin เดียวกันอาจมีแคชของงานอื่น)
const CACHE = PREFIX + 'v1' // เปลี่ยนเลขรุ่นทุกครั้งที่แก้ sw.js: activate จะลบแคชรุ่นเก่าของแอปนี้
const SHELL = ['/', '/manifest.webmanifest']
const NEVER = ['/api/', '/auth/', '/sanctum/', '/broadcasting/', '/ch20/', '/up'] // ห้ามแคชและไม่ยุ่งกับคำขอเหล่านี้เลย
const OFFLINE = () => new Response('ออฟไลน์ และยังไม่มีเปลือกแอปในแคช', { status: 503, headers: { 'Content-Type': 'text/plain; charset=utf-8' } })

// skipWaiting + clients.claim: รุ่นใหม่คุมหน้าที่เปิดอยู่ทันที หน้าเก่าอาจอ้างไฟล์ /assets/ ของ build เก่า ซึ่งถูกลบพร้อมแคชรุ่นเก่า จึงควรโหลดหน้าซ้ำหลังอัปเดต
self.addEventListener('install', (e) => { self.skipWaiting(); e.waitUntil(caches.open(CACHE).then((c) => c.addAll(SHELL))) })
self.addEventListener('activate', (e) => e.waitUntil(
  caches.keys().then((ks) => Promise.all(ks.filter((k) => k.startsWith(PREFIX) && k !== CACHE).map((k) => caches.delete(k)))).then(() => self.clients.claim())))

self.addEventListener('fetch', (e) => {
  const req = e.request, url = new URL(req.url)
  if (req.method !== 'GET' || url.origin !== location.origin) return // POST/PATCH/DELETE และคำขอข้ามต้นทางผ่านไปเครือข่ายตามปกติ
  if (NEVER.some((p) => url.pathname.startsWith(p))) return
  // เขียนแคชต้องต่ออายุ fetch event ด้วย waitUntil ไม่เช่นนั้น service worker อาจถูกหยุดก่อนเขียนเสร็จ
  const put = (key, r) => e.waitUntil(caches.open(CACHE).then((c) => c.put(key, r)))
  const hit = (key) => caches.match(key, { cacheName: CACHE }) // ค้นเฉพาะแคชของแอปนี้
  if (req.mode === 'navigate') { // หน้า HTML: เครือข่ายก่อน ล้มแล้วใช้เปลือกที่แคชไว้
    e.respondWith(fetch(req).then((r) => {
      // เก็บเฉพาะคำตอบ HTML ปกติ ไม่ใช่การเปลี่ยนเส้นทาง/ข้อผิดพลาด (เปลือกของแอปนี้เป็น HTML สาธารณะ ไม่มีข้อมูลรายบุคคล)
      if (r.ok && !r.redirected && (r.headers.get('content-type') || '').includes('text/html')) put('/', r.clone())
      return r
    }).catch(() => hit('/').then((m) => m || OFFLINE())))
  } else if (url.pathname.startsWith('/assets/')) { // ไฟล์มีแฮช: แคชก่อน
    e.respondWith(hit(req).then((m) => m || fetch(req).then((r) => { if (r.ok) put(req, r.clone()); return r })))
  }
})
