import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { describeError } from '../../api/describeError.ts'
import { patchTaskStatus, queryKeys } from '../../api/queries.ts'
import { postTask, type NewTask } from '../../api/queries.ts'
import { useUiStore } from '../../stores/uiStore.ts'
import { tasksQueryOptions } from '../../api/queries.ts'
import type { TaskStatus } from '../../types.ts'
import type { TaskFilters } from '../../types.ts'

// hook ใช้ซ้ำ: คอมโพเนนต์ไม่รู้ว่าข้อมูลมาจากไหน (queryKey มีตัวกรอง → ตัวกรองต่างกันแคชแยกกัน)
export function useTasks(filters: TaskFilters) {
  return useQuery({ ...tasksQueryOptions(filters), placeholderData: keepPreviousData })
}

export function useUpdateTaskStatus() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()
  const pushToast = useUiStore((s) => s.pushToast)
  return useMutation({
    mutationFn: ({ id, status }: { id: number; status: TaskStatus }) => patchTaskStatus(id, status),
    // เปลี่ยนสถานะสำเร็จ → ข้อมูลรายการเก่าแล้ว: ทำให้ ['tasks'] ทุกตัวกรอง "เก่า" และดึงใหม่ (ไม่ทำ optimistic update ในบทนี้)
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: queryKeys.tasks.all })
      pushToast('success', t('toast.statusChanged'))
    },
    onError: (err) => pushToast('error', describeError(err, t)),
  })
}

export function useCreateTask() {
  const queryClient = useQueryClient()
  const { t } = useTranslation()
  const pushToast = useUiStore((s) => s.pushToast)
  return useMutation({
    mutationFn: (input: NewTask) => postTask(input),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: queryKeys.tasks.all })
      pushToast('success', t('toast.taskCreated'))
    },
  })
}
