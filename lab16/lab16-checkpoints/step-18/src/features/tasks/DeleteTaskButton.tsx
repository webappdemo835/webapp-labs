import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useNavigate } from 'react-router'
import { describeError } from '../../api/describeError.ts'
import { deleteTask, queryKeys } from '../../api/queries.ts'
import { ConfirmDialog } from '../../components/ConfirmDialog.tsx'
import { Button } from '../../components/ui/Button.tsx'
import { useUiStore } from '../../stores/uiStore.ts'
import type { Task } from '../../types.ts'
import { useAuthSession } from '../auth/useAuthSession.ts'

// ลบงาน: เฉพาะ admin (ปุ่มซ่อนสำหรับคนอื่น = UX; ด่านจริงคือ Policy ของเซิร์ฟเวอร์ → 403) + ยืนยันด้วย dialog
export function DeleteTaskButton({ task }: { task: Task }) {
  const { can } = useAuthSession()
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const [confirming, setConfirming] = useState(false)
  const pushToast = useUiStore((s) => s.pushToast)
  const remove = useMutation({
    mutationFn: () => deleteTask(task.id),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: queryKeys.tasks.all })
      pushToast('success', "ลบงานแล้ว")
      void navigate('/tasks')
    },
    onError: (err) => {
      setConfirming(false)
      pushToast('error', describeError(err))
    },
  })
  if (!can('delete')) return null
  return (
    <>
      <Button variant="danger" onClick={() => setConfirming(true)}>ลบงาน</Button>
      <ConfirmDialog open={confirming} title={"ลบงานนี้หรือไม่"} confirmLabel={"ลบงาน"} onConfirm={() => remove.mutate()} onClose={() => setConfirming(false)}>
        {`งาน “${task.title}” จะถูกลบถาวร`}
      </ConfirmDialog>
    </>
  )
}
