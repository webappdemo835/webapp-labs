// next หลัง login: รับเฉพาะ path ภายในที่แอปมี (กัน open redirect) — นอกนั้นไป /tasks
const KNOWN_PATHS = [/^\/tasks$/, /^\/tasks\/new$/, /^\/tasks\/\d+$/, /^\/admin$/, /^\/about$/]
const FALLBACK = '/tasks'

export function safeNext(raw: string | null): string {
  if (!raw) return FALLBACK
  // ต้องขึ้นต้นด้วย / ตัวเดียว ไม่มี scheme ไม่มี backslash
  if (!raw.startsWith('/') || raw.startsWith('//') || raw.includes('\\')) return FALLBACK
  let url: URL
  try {
    url = new URL(raw, 'http://internal.invalid') // ตัวแยก URL ตัด tab/newline ให้เหมือนเบราว์เซอร์
  } catch {
    return FALLBACK
  }
  if (url.origin !== 'http://internal.invalid') return FALLBACK
  if (!KNOWN_PATHS.some((p) => p.test(url.pathname))) return FALLBACK // รวม /login (กัน loop) และเส้นทางที่ไม่มี
  return url.pathname + url.search
}
