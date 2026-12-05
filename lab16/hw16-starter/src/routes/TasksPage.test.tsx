import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { member, renderWithProviders } from '../test/renderWithProviders.tsx'
import { TasksPage } from './TasksPage.tsx'

const empty = { data: [], links: { first: '', last: '', prev: null, next: null }, meta: { current_page: 1, last_page: 1, per_page: 10, total: 0 } }

describe('TasksPage', () => {
  it('เปลี่ยนตัวกรองสถานะ → URL เปลี่ยน (ตัวกรองอยู่ใน search params) และยิงคำขอตามตัวกรอง', async () => {
    const f = vi.fn().mockImplementation(async () => new Response(JSON.stringify(empty), { status: 200, headers: { 'Content-Type': 'application/json' } }))
    vi.stubGlobal('fetch', f)
    const user = userEvent.setup()
    renderWithProviders(<TasksPage />, { user: member, route: '/tasks' })
    await screen.findByText('ไม่มีงานที่ตรงกับตัวกรอง')
    await user.selectOptions(screen.getByLabelText('กรองตามสถานะ'), 'doing')
    expect(screen.getByLabelText('กรองตามสถานะ')).toHaveValue('doing')
    await vi.waitFor(() => expect(f.mock.calls.some((c) => String(c[0]).includes('status=doing'))).toBe(true))
  })
})
