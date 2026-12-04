import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it } from 'vitest'
import { renderWithProviders } from '../../test/renderWithProviders.tsx'
import { LoginForm } from './LoginForm.tsx'

describe('LoginForm', () => {
  it('ส่งฟอร์มว่าง → ข้อความไทยใต้ช่อง + aria-invalid + โฟกัสช่องแรก', async () => {
    const user = userEvent.setup()
    renderWithProviders(<LoginForm next={null} />)

    await user.click(screen.getByRole('button', { name: 'เข้าสู่ระบบ' }))

    expect(await screen.findAllByText('กรุณากรอกข้อมูลในช่องนี้')).toHaveLength(2)
    const email = screen.getByLabelText('อีเมล')
    expect(email).toHaveAttribute('aria-invalid', 'true')
    expect(email).toHaveFocus()
  })
})
