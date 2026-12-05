import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { renderWithProviders } from '../test/renderWithProviders.tsx'
import { ListBoundary } from './ErrorBoundary.tsx'

describe('ListBoundary', () => {
  it('ลูกโยน error → ข้อความสำรอง + ปุ่มลองใหม่ (แก้ต้นเหตุแล้วกลับมาแสดงผล)', async () => {
    vi.spyOn(console, 'error').mockImplementation(() => {}) // React/boundary พิมพ์ error ลง console ตามปกติ
    let broken = true
    function Child() {
      if (broken) throw new Error('พัง')
      return <p>รายการปกติ</p>
    }
    const user = userEvent.setup()
    renderWithProviders(
      <ListBoundary>
        <Child />
      </ListBoundary>,
    )

    expect(screen.getByRole('alert')).toHaveTextContent('แสดงรายการงานไม่ได้ในขณะนี้')
    // กดลองใหม่ขณะต้นเหตุยังอยู่ = โยนซ้ำ (ยังเห็น fallback); แก้ต้นเหตุก่อนแล้ว remount ด้วย key → กลับมาปกติ
    broken = false
    await user.click(screen.getByRole('button', { name: 'ลองใหม่' }))
    expect(screen.getByText('รายการปกติ')).toBeInTheDocument()
  })
})
