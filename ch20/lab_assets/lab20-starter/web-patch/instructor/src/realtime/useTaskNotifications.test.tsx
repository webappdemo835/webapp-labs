import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { renderHook } from '@testing-library/react'
import type { ReactNode } from 'react'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { queryKeys } from '../api/queries.ts'
import { useUiStore } from '../stores/uiStore.ts'

// Echo จำลอง: เก็บ listener ต่อ (ช่อง, ชื่อเหตุการณ์) และนับการ leave/disconnect — ไม่ต่อ WebSocket จริง
type Listener = (e: { task_id: number; status: string }) => void
const fakes: FakeEcho[] = []
class FakeEcho {
  listeners = new Map<string, Listener>()
  bound = new Map<string, () => void>()
  subscribed: string[] = []
  left: string[] = []
  disconnected = 0
  connector = { pusher: { connection: { bind: (ev: string, cb: () => void) => { this.bound.set(ev, cb) }, unbind: (ev: string) => { this.bound.delete(ev) } } } }
  private(channel: string) {
    this.subscribed.push(channel)
    const chan = { listen: (ev: string, cb: Listener) => { this.listeners.set(`${channel}|${ev}`, cb); return chan } }
    return chan
  }
  leave(channel: string) { this.left.push(channel) }
  disconnect() { this.disconnected++ }
}
vi.mock('./echo.ts', () => ({ createEcho: () => { const f = new FakeEcho(); fakes.push(f); return f } }))
const { useTaskNotifications } = await import('./useTaskNotifications.ts')

function setup(userId: number, strict = false) {
  const client = new QueryClient()
  const spy = vi.spyOn(client, 'invalidateQueries')
  const wrapper = ({ children }: { children: ReactNode }) => <QueryClientProvider client={client}>{children}</QueryClientProvider>
  const hook = renderHook(({ id }) => useTaskNotifications(id), { wrapper, initialProps: { id: userId }, reactStrictMode: strict })
  return { client, spy, ...hook }
}

describe('useTaskNotifications', () => {
  beforeEach(() => { fakes.length = 0 })

  it('สมัครช่องส่วนตัวของผู้ใช้และฟังเหตุการณ์ที่มีจุดนำหน้า', () => {
    setup(2)
    expect(fakes).toHaveLength(1)
    expect(fakes[0].subscribed).toEqual(['App.Models.User.2'])
    expect([...fakes[0].listeners.keys()]).toEqual(['App.Models.User.2|.task.status.changed'])
  })

  it('หนึ่งเหตุการณ์ = refetch รายการงาน 1 ครั้ง + toast 1 อัน', () => {
    const { spy } = setup(2)
    fakes[0].listeners.get('App.Models.User.2|.task.status.changed')?.({ task_id: 5, status: 'doing' })
    expect(spy).toHaveBeenCalledTimes(1)
    expect(spy).toHaveBeenCalledWith({ queryKey: queryKeys.tasks.all })
    const toasts = useUiStore.getState().toasts
    expect(toasts).toHaveLength(1)
    expect(toasts[0].message).toBe('งาน #5 เปลี่ยนสถานะเป็น doing')
  })

  it('unmount แล้วออกจากช่องและตัดการเชื่อมต่อ', () => {
    const { unmount } = setup(2)
    unmount()
    expect(fakes[0].left).toEqual(['App.Models.User.2'])
    expect(fakes[0].disconnected).toBe(1)
    expect(fakes[0].bound.size).toBe(0)
  })

  it('StrictMode ติดตั้ง 2 ครั้ง: ครั้งแรกถูกปิด เหลือการเชื่อมต่อที่เปิดอยู่ 1', () => {
    setup(2, true)
    expect(fakes).toHaveLength(2)
    const open = fakes.filter((f) => f.disconnected === 0)
    expect(open).toHaveLength(1)
  })

  it('เปลี่ยนผู้ใช้: ปิดของคนเดิม สมัครเฉพาะช่องคนใหม่', () => {
    const { rerender } = setup(2)
    rerender({ id: 3 })
    expect(fakes[0].disconnected).toBe(1)
    expect(fakes[1].subscribed).toEqual(['App.Models.User.3'])
  })

  it('ต่อใหม่หลังหลุด = refetch แต่การเชื่อมต่อครั้งแรกไม่ refetch', () => {
    const { spy } = setup(2)
    const onConnected = fakes[0].bound.get('connected')
    expect(onConnected).toBeTypeOf('function')
    onConnected?.()
    expect(spy).not.toHaveBeenCalled()
    onConnected?.()
    expect(spy).toHaveBeenCalledTimes(1)
  })
})
