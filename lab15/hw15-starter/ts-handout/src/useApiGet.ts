// โครงให้เติม: LoadState<T> และ useApiGet<T> (generic) — ตัวอย่าง effect/abort/aborted-check ดูจาก useApiGet.js เดิมแล้วใส่ชนิด
import { useEffect, useState } from 'react'
import { describeError, request, InvalidResponseError } from './api.ts'

// TODO: ประกาศ LoadState<T> เป็น discriminated union (idle | loading | error ที่มี message | success ที่มี data: T)
export type LoadState<T> = { status: 'idle' } | { status: 'success'; data: T }

// TODO: ใส่ชนิดให้ path, token, guard (guard เป็นฟังก์ชันรับ unknown แล้วคืน x is T) และชนิดคืนค่า
export function useApiGet<T>(path: string, token: string, guard: (x: unknown) => x is T): LoadState<T> {
  void [useEffect, useState, describeError, request, InvalidResponseError, path, token, guard]
  return { status: 'idle' }
}
