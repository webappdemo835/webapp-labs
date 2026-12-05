import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { member, renderWithProviders } from '../../test/renderWithProviders.tsx'
import { TaskForm } from '../tasks/TaskForm.tsx'

const good = { category: 'test', confidence: 0.8321, scores: { design: 0, code: 0.1559, test: 0.8321, docs: 0.012 }, model_version: 'tinynb-ba3c2b75', needs_review: false }
const json = (status: number, body: unknown) =>
  new Response(JSON.stringify(body), { status, headers: { 'Content-Type': status >= 400 ? 'application/problem+json' : 'application/json' } })

describe('ปุ่มแนะนำหมวดหมู่', () => {
  it('ตัวอย่าง: สำเร็จ → แสดงป้ายคำแนะนำจาก AI โดยยังไม่เติมชื่องาน', async () => {
    document.cookie = 'XSRF-TOKEN=t; path=/' // ให้ request() ไม่ต้องเรียก /sanctum/csrf-cookie ในเทสต์
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(json(200, { data: good })))
    const user = userEvent.setup()
    renderWithProviders(<TaskForm />, { user: member })
    await user.type(screen.getByLabelText('ชื่องาน'), 'เขียนเทสต์ตะกร้า')
    await user.click(screen.getByRole('button', { name: 'แนะนำหมวดหมู่' }))
    expect(await screen.findByText('คำแนะนำจาก AI — ตรวจก่อนใช้')).toBeInTheDocument()
    expect(screen.getByLabelText('ชื่องาน')).toHaveValue('เขียนเทสต์ตะกร้า')
  })

  // STUDENT: เขียนอีก 2 เทสต์ให้ผ่านหลังทำข้อ 5.1 ครบ
  it.todo('504 → แสดงข้อความหมดเวลา (role="alert") และเรียก fetch ครั้งเดียว (ไม่ลองซ้ำเอง)')
  it.todo('ผลเก่าถูกทิ้ง: แก้ชื่อระหว่างรอ แล้วคำตอบที่มาช้าไม่ปรากฏ')
})
