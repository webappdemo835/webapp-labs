import { useEffect, useState } from 'react'
import { describeError, request, InvalidResponseError } from './api.js'

// สถานะที่ hook คืน: { status: 'idle' | 'loading' | 'error' | 'success', ... }
// ใช้ใต้คอมโพเนนต์ที่ถูกกำหนด key ตาม (ตัวกรอง, token ที่ส่งแล้ว, จำนวนครั้งที่ลองใหม่):
// key เปลี่ยน = React สร้าง instance ใหม่ = state เริ่มที่ loading เอง ไม่ต้องตั้ง state ใน effect
// hook นี้ออกแบบสำหรับรูปแบบนี้เท่านั้น: ถ้า path, token หรือ guard เปลี่ยนโดย key ไม่เปลี่ยน
// state จะยังเป็นของคำขอเดิมระหว่างโหลด ผู้เรียกจึงต้องเปลี่ยน key ทุกครั้งที่คำขอเปลี่ยน
export function useApiGet(path, token, guard) {
  const [state, setState] = useState(token === '' ? { status: 'idle' } : { status: 'loading' })
  useEffect(() => {
    if (token === '') return
    const controller = new AbortController()
    request(path, token, controller.signal)
      .then((body) => {
        if (controller.signal.aborted) return
        if (guard(body)) setState({ status: 'success', data: body })
        else setState({ status: 'error', message: describeError(new InvalidResponseError('รูปแบบข้อมูลไม่ตรงสัญญา')) })
      })
      .catch((err) => {
        if (controller.signal.aborted) return
        setState({ status: 'error', message: describeError(err) })
      })
    return () => controller.abort()
  }, [path, token, guard])
  return state
}
