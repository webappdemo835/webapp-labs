import { useQueryClient } from '@tanstack/react-query'
import { useEffect } from 'react'
import { createEcho } from './echo.ts'

// Lab 20 ขั้น 7: รับแจ้งเตือน real-time ของผู้ใช้ปัจจุบัน (ช่องส่วนตัว App.Models.User.{id})
// สิ่งที่ต้องเติม (ดูเอกสารขั้น 7):
//  7a) สมัครช่องส่วนตัว แล้วฟังเหตุการณ์ '.task.status.changed' (มีจุดนำหน้า) → invalidateQueries(queryKeys.tasks.all) + toast ผ่าน useUiStore
//  7b) cleanup ของ useEffect: echo.leave(channelName) แล้ว echo.disconnect() (StrictMode ติดตั้ง 2 ครั้ง ต้องเหลือการเชื่อมต่อเดียว)
//  7c) เมื่อ WebSocket หลุดแล้วต่อใหม่ ('connected' ครั้งที่ 2 เป็นต้นไป) → invalidateQueries เพื่อดึงข้อมูลจริงจาก API
export function useTaskNotifications(userId: number): void {
  const queryClient = useQueryClient()
  useEffect(() => {
    const echo = createEcho()
    const channelName = `App.Models.User.${userId}`
    // TODO(ขั้น 7a): echo.private(channelName).listen('.task.status.changed', ...)
    // TODO(ขั้น 7c): echo.connector.pusher.connection.bind('connected', ...)
    // TODO(ขั้น 7b): return () => { ... }
    void echo
    void channelName
    void queryClient
  }, [userId, queryClient])
}
