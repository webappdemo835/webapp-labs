import { useQueryClient } from '@tanstack/react-query'
import { useEffect } from 'react'
import { queryKeys } from '../api/queries.ts'
import { useUiStore } from '../stores/uiStore.ts'
import { createEcho } from './echo.ts'

interface StatusChanged {
  task_id: number
  status: string
}

// สมัครช่องส่วนตัวของผู้ใช้ปัจจุบัน; เมื่อ unmount/ออกจากระบบ/สลับผู้ใช้ → leave + disconnect (กัน listener ซ้ำและ connection ของเซสชันเก่า)
export function useTaskNotifications(userId: number): void {
  const queryClient = useQueryClient()
  useEffect(() => {
    const echo = createEcho()
    const channelName = `App.Models.User.${userId}`
    echo
      .private(channelName)
      .listen('.task.status.changed', (e: StatusChanged) => {
        void queryClient.invalidateQueries({ queryKey: queryKeys.tasks.all })
        useUiStore.getState().pushToast('info', `งาน #${e.task_id} เปลี่ยนสถานะเป็น ${e.status}`)
      })
    // หลุดแล้วต่อใหม่: event ที่ผ่านไประหว่างหลุดไม่ถูกส่งซ้ำ → ดึงข้อมูลจริงจาก API ใหม่
    const pusher = echo.connector.pusher
    let first = true
    const onConnected = () => {
      if (first) { first = false; return }
      void queryClient.invalidateQueries({ queryKey: queryKeys.tasks.all })
    }
    pusher.connection.bind('connected', onConnected)
    return () => {
      pusher.connection.unbind('connected', onConnected)
      echo.leave(channelName)
      echo.disconnect()
    }
  }, [userId, queryClient])
}
