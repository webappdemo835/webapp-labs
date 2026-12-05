import type { ReactNode } from 'react'
import { Link } from 'react-router'

// โครงหน้าสาธารณะ (ไม่ต้องล็อกอิน): แถบบนอย่างง่าย + เนื้อหาหลัก
export function PublicShell({ children, landmark = true }: { children: ReactNode; landmark?: boolean }) {
  return (
    <>
      <header className="border-b border-slate-300 bg-white">
        <div className="mx-auto flex max-w-3xl items-center justify-between gap-3 px-4 py-3">
          <Link to="/tasks" className="text-xl font-semibold text-brand-700">taskboard</Link>
          <nav aria-label={"เมนูหลัก"} className="flex items-center gap-4">
            <Link to="/about" className="underline">เกี่ยวกับ</Link>
          </nav>
        </div>
      </header>
      {landmark ? (
        <main id="main" tabIndex={-1} className="mx-auto max-w-3xl px-4 py-6 focus:outline-none">
          {children}
        </main>
      ) : (
        <div id="main" tabIndex={-1} className="mx-auto max-w-3xl px-4 py-6 focus:outline-none">
          {children}
        </div>
      )}
    </>
  )
}
