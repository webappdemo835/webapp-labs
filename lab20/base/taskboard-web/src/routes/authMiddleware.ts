import { redirect, type MiddlewareFunction } from 'react-router'
import { fetchMe, queryKeys } from '../api/queries.ts'
import { queryClient } from '../api/queryClient.ts'
import { ApiError } from '../api/errors.ts'
import { endSession, getAuthState, markAnonymous, markAuthenticated } from '../api/session.ts'
import { safeNext } from '../features/auth/safeNext.ts'

// ถาม me ใหม่เสมอ (staleTime: 0): me ที่ cache ไว้ 30 วินาทีจะไม่ถามเซิร์ฟเวอร์ — cache ฝั่งไคลเอนต์ = ความเชื่อชั่วคราว ด่านจริงคือเซิร์ฟเวอร์ (Policy/401/403)
function askMe() {
  return queryClient.query({ queryKey: queryKeys.me, queryFn: ({ signal }) => fetchMe(signal, 'return'), staleTime: 0 })
}

// เส้นทางที่ต้องล็อกอิน: 401 → ไป /login?next=… ; network/5xx → ไม่ redirect ไม่เก็บกวาด ส่งต่อให้ errorElement
export const requireSession: MiddlewareFunction = async ({ request }) => {
  const url = new URL(request.url)
  const next = encodeURIComponent(url.pathname + url.search)
  try {
    await askMe()
    markAuthenticated()
  } catch (err) {
    if (err instanceof ApiError && err.status === 401) {
      // เคยล็อกอินในหน้านี้ = เซสชันสิ้นสุด: เก็บกวาด 1 ครั้งแล้ว redirect 1 ครั้ง (endSession ไม่ navigate เอง); ไม่เคย = เงียบ ๆ
      const wasAuthenticated = getAuthState() === 'authenticated'
      if (wasAuthenticated) endSession({ navigate: false })
      else markAnonymous()
      throw redirect(`/login?${wasAuthenticated ? 'expired=1&' : ''}next=${next}`)
    }
    throw err
  }
}

// /login: ล็อกอินอยู่แล้ว → ไปหน้าที่ควรไป (ไม่เข้าลูป: /login ไม่ผ่าน requireSession)
export const redirectIfAuthenticated: MiddlewareFunction = async ({ request }) => {
  const next = new URL(request.url).searchParams.get('next')
  let authenticated = false
  try {
    await askMe()
    authenticated = true
  } catch {
    markAnonymous() // 401 หรือเครือข่ายล้ม: แสดงหน้า login ตามปกติ
  }
  if (authenticated) {
    markAuthenticated()
    throw redirect(safeNext(next))
  }
}
