import { useCallback, useState } from 'react'
import { requestAs } from '../../api/api.ts'
import { isSuggestionEnvelope, type Suggestion } from './aiTypes.ts'

// งบเวลา: Laravel ใช้ได้สูงสุด ~6.4 วินาที → ฝั่งเบราว์เซอร์ต้องรอนานกว่านั้น (ใช้ 10 วินาที)
export const CLIENT_TIMEOUT_MS = 10_000

export type AiFailure =
  | { kind: 'timeout' } // 504
  | { kind: 'busy'; retryAfter: number | null } // 503 + Retry-After
  | { kind: 'unavailable' } // 502
  | { kind: 'forbidden' } // 403
  | { kind: 'invalid' } // 422 หรือคำตอบผิดรูป
  | { kind: 'network' }
  | { kind: 'unknown' }

export type AiState =
  | { status: 'idle' }
  | { status: 'loading' }
  | { status: 'success'; suggestion: Suggestion }
  | { status: 'error'; failure: AiFailure }

// เรียก Laravel เท่านั้น (ไม่เรียก ai-service ตรง ไม่มีคีย์ในเบราว์เซอร์) และไม่ลองซ้ำเอง
export function useAiSuggestion() {
  const [state, setState] = useState<AiState>({ status: 'idle' })

  // STUDENT: (ข้อ 5.1) ทิ้งผลเก่า — สร้าง AbortController + เลขรุ่นคำขอ (useRef) ก่อนเรียก;
  //          คำตอบที่มาถึงเมื่อเลขรุ่นไม่ตรงปัจจุบัน (ชื่อเปลี่ยน/ออกจากหน้า) ต้องไม่ setState; ตั้ง timer CLIENT_TIMEOUT_MS แล้ว abort
  const reset = useCallback(() => {
    // STUDENT: ยกเลิกคำขอที่ค้าง + เพิ่มเลขรุ่น
    setState({ status: 'idle' })
  }, [])

  const suggest = useCallback(async (title: string) => {
    setState({ status: 'loading' })
    try {
      const body = await requestAs('/api/v1/ai/suggestions', isSuggestionEnvelope, { method: 'POST', body: { title } })
      setState({ status: 'success', suggestion: body.data })
    } catch {
      // STUDENT: (ข้อ 5.1) แยกข้อผิดพลาดตาม ApiError.status: 504 → timeout, 503 → busy (อ่าน retryAfter), 502 → unavailable,
      //          403 → forbidden, 422 → invalid, kind 'network' → network; ยกเลิกเอง (AbortError) ต้องไม่ขึ้นเป็นข้อผิดพลาด
      setState({ status: 'error', failure: { kind: 'unknown' } })
    }
  }, [])

  return { state, suggest, reset }
}
