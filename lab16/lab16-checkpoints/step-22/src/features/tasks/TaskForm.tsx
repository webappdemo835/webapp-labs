import { zodResolver } from '@hookform/resolvers/zod'
import { useForm, type FieldPath } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { useNavigate } from 'react-router'
import { describeError } from '../../api/describeError.ts'
import { ApiError } from '../../api/errors.ts'
import { Button } from '../../components/ui/Button.tsx'
import { Field } from '../../components/ui/Field.tsx'
import { SelectField } from '../../components/ui/SelectField.tsx'
import { PROJECTS, USERS } from './lookups.ts'
import { taskSchema, type TaskFormValues } from './taskSchema.ts'
import { useCreateTask } from './useTasks.ts'

// ลำดับฟิลด์ตามหน้าจอ: ใช้เลือกฟิลด์ "แรก" ที่ผิดเพื่อย้ายโฟกัส
const ORDER: FieldPath<TaskFormValues>[] = ['title', 'projectId', 'assigneeId', 'dueDate']
// ชื่อฟิลด์ของ API (snake_case) → ชื่อฟิลด์ของฟอร์ม
const SERVER_FIELD: Record<string, FieldPath<TaskFormValues>> = { title: 'title', project_id: 'projectId', assignee_id: 'assigneeId', due_date: 'dueDate' }

export function TaskForm() {
  const { t } = useTranslation()
  const navigate = useNavigate()
  const create = useCreateTask()
  const {
    register,
    handleSubmit,
    setError,
    setFocus,
    formState: { errors },
  } = useForm<TaskFormValues>({ resolver: zodResolver(taskSchema), defaultValues: { title: '', projectId: '', assigneeId: '', dueDate: '' } })

  async function onSubmit(values: TaskFormValues) {
    try {
      await create.mutateAsync({
        project_id: Number(values.projectId),
        title: values.title.trim(),
        ...(values.assigneeId ? { assignee_id: Number(values.assigneeId) } : {}),
        ...(values.dueDate ? { due_date: values.dueDate } : {}),
      })
      void navigate('/tasks')
    } catch (err) {
      if (err instanceof ApiError && err.status === 422 && err.problem?.errors) {
        // ตั้ง error ครบทุกฟิลด์ก่อน (ไม่ใส่ shouldFocus: โฟกัสจะค้างที่ฟิลด์สุดท้าย) แล้วย้ายโฟกัสไปฟิลด์แรกที่ผิดครั้งเดียว
        const failed = new Set<FieldPath<TaskFormValues>>()
        let unknown = false
        for (const [serverField, messages] of Object.entries(err.problem.errors)) {
          const field = Object.hasOwn(SERVER_FIELD, serverField) ? SERVER_FIELD[serverField] : undefined // ชื่อจากเซิร์ฟเวอร์เป็นอะไรก็ได้ (เช่น toString) ห้ามไปหยิบสมบัติที่สืบทอดมา
          if (field && messages[0]) {
            setError(field, { type: 'server', message: messages[0] })
            failed.add(field)
          } else unknown = true
        }
        const first = ORDER.find((f) => failed.has(f))
        if (first) setFocus(first)
        if (unknown || !first) setError('root.serverError', { type: 'server', message: describeError(err, t) })
      } else {
        setError('root.serverError', { type: 'server', message: describeError(err, t) })
      }
    }
  }

  return (
    <form noValidate onSubmit={handleSubmit(onSubmit)} aria-label={t('tasks.new')} className="max-w-xl">
      {errors.root?.serverError ? (
        <p role="alert" className="mb-4 rounded-md border border-red-700 bg-red-50 px-3 py-2 text-red-900">
          {errors.root.serverError.message}
        </p>
      ) : null}
      <Field id="title" label={t('tasks.fieldTitle')} error={errors.title} {...register('title')} />
      <SelectField id="projectId" label={t('tasks.fieldProject')} error={errors.projectId} {...register('projectId')}>
        <option value="">{t('tasks.chooseProject')}</option>
        {PROJECTS.map((p) => (
          <option key={p.id} value={p.id}>
            {p.name}
          </option>
        ))}
      </SelectField>
      <SelectField id="assigneeId" label={t('tasks.fieldAssignee')} error={errors.assigneeId} {...register('assigneeId')}>
        <option value="">{t('tasks.unassigned')}</option>
        {USERS.map((u) => (
          <option key={u.id} value={u.id}>
            {u.name}
          </option>
        ))}
      </SelectField>
      <Field id="dueDate" type="date" label={t('tasks.fieldDue')} error={errors.dueDate} {...register('dueDate')} />
      <Button type="submit" disabled={create.isPending}>
        {t('tasks.create')}
      </Button>
    </form>
  )
}
