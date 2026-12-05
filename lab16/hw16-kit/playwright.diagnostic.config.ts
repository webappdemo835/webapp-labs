import { defineConfig } from '@playwright/test'
import base from './playwright.config.ts'

// ของผู้สอน: ใช้สาธิต trace viewer (retries: 1 + trace เมื่อล้มครั้งแรก) — trace มี header/คุกกี้/DOM จึงห้ามส่งในการบ้าน
export default defineConfig({
  ...base,
  retries: 1,
  use: { ...base.use, trace: 'on-first-retry' },
  reporter: [['list']],
})
