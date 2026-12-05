import type { ProblemDetails } from '../types.ts'

export type ApiErrorKind = 'network' | 'http' | 'invalid'

// ประกาศฟิลด์แล้วกำหนดใน constructor (erasableSyntaxOnly ห้าม parameter properties)
export class ApiError extends Error {
  kind: ApiErrorKind
  status: number
  problem: ProblemDetails | null
  retryAfter: string | null
  constructor(kind: ApiErrorKind, message: string, status = 0, problem: ProblemDetails | null = null, retryAfter: string | null = null) {
    super(message)
    this.kind = kind
    this.status = status
    this.problem = problem
    this.retryAfter = retryAfter
  }
}

export function isAbortError(err: unknown): boolean {
  return err instanceof DOMException && err.name === 'AbortError'
}
export function abortError(): DOMException {
  return new DOMException('คำขอถูกยกเลิก', 'AbortError')
}
