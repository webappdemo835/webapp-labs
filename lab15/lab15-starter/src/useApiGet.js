import { useEffect, useState } from 'react'
import { describeError, request, InvalidResponseError } from './api.js'

// ส่วน C ขั้น 18: hook ดึงข้อมูลด้วย GET พร้อม Bearer token
// สถานะที่คืน: { status: 'idle' } | { status: 'loading' } | { status: 'error', message } | { status: 'success', data }
// ใช้ใต้คอมโพเนนต์ที่ถูกกำหนด key ตาม (ตัวกรอง, เลข revision) —
// key เปลี่ยน = React สร้าง instance ใหม่ = state เริ่มที่ loading เอง ไม่ต้องตั้ง state ใน effect
// hook นี้ออกแบบสำหรับรูปแบบนี้เท่านั้น: ถ้า path, token หรือ guard เปลี่ยนโดย key ไม่เปลี่ยน
// state จะยังเป็นของคำขอเดิมระหว่างโหลด ผู้เรียกจึงต้องเปลี่ยน key ทุกครั้งที่คำขอเปลี่ยน
export function useApiGet(path, token, guard) {
  const [state, setState] = useState(token === '' ? { status: 'idle' } : { status: 'loading' })
  useEffect(() => {
    if (token === '') return
    // TODO 1: สร้าง AbortController
    // TODO 2: เรียก request(path, token, controller.signal) แล้ว
    //   .then: ถ้า controller.signal.aborted ให้ return; ถ้า guard(body) ผ่านให้ setState success
    //          ไม่ผ่านให้ setState error ด้วย describeError(new InvalidResponseError('รูปแบบข้อมูลไม่ตรงสัญญา'))
    //   .catch: ถ้า aborted ให้ return; ไม่เช่นนั้น setState error ด้วย describeError(err)
    // TODO 3: คืนฟังก์ชัน cleanup ที่เรียก controller.abort()
    void [setState, request, describeError, InvalidResponseError, path, guard]
  }, [path, token, guard])
  return state
}
