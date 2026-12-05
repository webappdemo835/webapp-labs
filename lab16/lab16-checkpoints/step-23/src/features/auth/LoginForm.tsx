import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { useNavigate } from 'react-router'
import { describeError } from '../../api/describeError.ts'
import { ApiError } from '../../api/errors.ts'
import { postLogin, queryKeys } from '../../api/queries.ts'
import { startIdentity } from '../../api/session.ts'
import { Button } from '../../components/ui/Button.tsx'
import { Field } from '../../components/ui/Field.tsx'
import { useAuthState } from '../../hooks/useAuthState.ts'
import { safeNext } from './safeNext.ts'
import { loginSchema, type LoginValues } from './loginSchema.ts'

export function LoginForm({ next }: { next: string | null }) {
  const { t } = useTranslation()
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const authState = useAuthState()
  const {
    register,
    handleSubmit,
    setError,
    setFocus,
    formState: { errors },
  } = useForm<LoginValues>({ resolver: zodResolver(loginSchema) })
  const login = useMutation({ mutationFn: (v: LoginValues) => postLogin(v.email, v.password) })

  async function onSubmit(values: LoginValues) {
    try {
      const user = await login.mutateAsync(values)
      startIdentity()
      queryClient.setQueryData(queryKeys.me, user)
      void navigate(safeNext(next), { replace: true })
    } catch (err) {
      if (err instanceof ApiError && err.status === 401) {
        setError('root.serverError', { type: 'server', message: t('auth.invalidCredentials') })
      } else if (err instanceof ApiError && err.status === 422 && err.problem?.errors) {
        const first = Object.keys(err.problem.errors).find((k) => k === 'email' || k === 'password')
        for (const field of ['email', 'password'] as const) {
          const msg = err.problem.errors[field]?.[0]
          if (msg) setError(field, { type: 'server', message: msg })
        }
        if (first === 'email' || first === 'password') setFocus(first)
      } else {
        setError('root.serverError', { type: 'server', message: describeError(err, t) })
      }
    }
  }

  return (
    // noValidate: ไม่ให้เบราว์เซอร์หยุดการส่งด้วยกฎของมัน (required/type=email) ก่อนถึง RHF + Zod — ข้อความไทยจะไม่ขึ้น
    <form noValidate onSubmit={handleSubmit(onSubmit)} aria-label={t('auth.title')}>
      {errors.root?.serverError ? (
        <p role="alert" className="mb-4 rounded-md border border-red-700 bg-red-50 px-3 py-2 text-red-900">
          {errors.root.serverError.message}
        </p>
      ) : null}
      <Field id="email" type="email" autoComplete="username" label={t('auth.email')} error={errors.email} {...register('email')} />
      <Field id="password" type="password" autoComplete="current-password" label={t('auth.password')} error={errors.password} {...register('password')} />
      <Button type="submit" disabled={login.isPending || authState === 'ending'}>
        {t('auth.submit')}
      </Button>
    </form>
  )
}
