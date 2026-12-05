import { describe, expect, it } from 'vitest'
import { safeNext } from './safeNext.ts'

describe('safeNext (กัน open redirect)', () => {
  it.each([
    ['/tasks', '/tasks'],
    ['/tasks?status=todo&page=2', '/tasks?status=todo&page=2'],
    ['/tasks/7', '/tasks/7'],
    ['/admin', '/admin'],
  ])('รับ path ภายในที่แอปมี: %s', (raw, expected) => expect(safeNext(raw)).toBe(expected))

  it.each([null, '', 'https://evil.example', '//evil.example', '/\\evil.example', '/\t/evil.example', 'javascript:alert(1)', '/login', '/login?next=/tasks', '/no-such-page', 'tasks'])(
    'ปฏิเสธ → /tasks: %s',
    (raw) => expect(safeNext(raw)).toBe('/tasks'),
  )
})
