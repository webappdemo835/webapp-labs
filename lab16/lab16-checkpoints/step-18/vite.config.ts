import tailwindcss from '@tailwindcss/vite'
import react from '@vitejs/plugin-react'
import { defineConfig } from 'vitest/config'

// dev และ preview ใช้ host/port เดียวกันและ strictPort: ถ้าพอร์ตถูกใช้อยู่ ให้ล้มทันที ไม่เปลี่ยนไปพอร์ตอื่น
// (origin 127.0.0.1:5173 เท่านั้นที่อยู่ใน CORS และ SANCTUM_STATEFUL_DOMAINS ของ Laravel)
const bind = { host: '127.0.0.1', port: 5173, strictPort: true }

export default defineConfig({
  plugins: [react(), tailwindcss()],
  server: bind,
  preview: bind,
  test: {
    environment: 'jsdom',
    passWithNoTests: true,
    setupFiles: ['./src/test/setup.ts'],
    include: ['src/**/*.test.{ts,tsx}'], // ไม่รวม e2e/*.spec.ts ของ Playwright
  },
})
