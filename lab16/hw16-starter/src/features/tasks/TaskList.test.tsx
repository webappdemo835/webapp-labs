import { screen } from '@testing-library/react'
import { describe, expect, it, vi } from 'vitest'
import { member, renderWithProviders } from '../../test/renderWithProviders.tsx'
import type { Paginated, Task } from '../../types.ts'
import { TaskList } from './TaskList.tsx'

function task(id: number, title: string, status: Task['status']): Task {
  return { id, project_id: 1, title, status, assignee_id: 2, due_date: null, created_at: '2026-12-01T00:00:00Z', updated_at: '2026-12-01T00:00:00Z' }
}
const page: Paginated<Task> = {
  data: [task(1, 'ออกแบบหน้าแรก', 'done'), task(5, 'ทดสอบบนมือถือ', 'todo'), task(7, 'ร่างความต้องการ', 'doing')],
  links: { first: '', last: '', prev: null, next: null },
  meta: { current_page: 1, last_page: 1, per_page: 10, total: 3 },
}

describe('TaskList', () => {
  it('กำลังโหลด → แสดงรายการ 3 งาน', async () => {
    // promise ที่ควบคุมเอง (deferred): fetch ที่ resolve ทันทีจะข้ามสถานะ loading ทำให้เทสต์ไม่เสถียร
    let resolve!: (r: Response) => void
    const pending = new Promise<Response>((r) => (resolve = r))
    vi.stubGlobal('fetch', vi.fn(() => pending))

    renderWithProviders(<TaskList filters={{ status: 'all', page: 1 }} />, { user: member })
    expect(screen.getByText('กำลังโหลด…')).toBeInTheDocument()

    resolve(new Response(JSON.stringify(page), { status: 200, headers: { 'Content-Type': 'application/json' } }))
    expect(await screen.findAllByRole('listitem')).toHaveLength(3)
    expect(screen.getByRole('link', { name: 'ออกแบบหน้าแรก' })).toBeInTheDocument()
  })
})
