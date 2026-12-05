import { QueryClient } from '@tanstack/react-query'
import { ApiError, isAbortError } from './errors.ts'

// ลองซ้ำเฉพาะความล้มเหลวชั่วคราว (เครือข่ายล่ม, 502/503/504) ไม่เกิน 2 ครั้ง; 4xx ทุกตัวและ AbortError ไม่ลองซ้ำ
export function shouldRetry(failureCount: number, error: unknown): boolean {
  if (isAbortError(error)) return false
  if (!(error instanceof ApiError)) return false
  if (failureCount >= 2) return false
  if (error.kind === 'network') return true
  return error.kind === 'http' && [502, 503, 504].includes(error.status)
}

export function createQueryClient(): QueryClient {
  return new QueryClient({
    defaultOptions: {
      queries: { staleTime: 30_000, retry: shouldRetry },
      mutations: { retry: false }, // POST/PATCH ไม่ซ้ำ
    },
  })
}

export const queryClient = createQueryClient()
