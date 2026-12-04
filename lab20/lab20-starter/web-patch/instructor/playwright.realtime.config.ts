import { defineConfig } from '@playwright/test'

// Lab 20 (ผู้สอน/ผู้ตรวจ): spec real-time หลายผู้ใช้ — ไม่เริ่มเซิร์ฟเวอร์เอง (ใช้ lab20-ctl.mjs เริ่ม laravel + reverb + vite/preview ก่อน)
// PW_CHANNEL=msedge เมื่อไม่มี Chromium ของ Playwright (เครื่อง Windows ที่ลงเฉพาะ Edge); ไม่เก็บ trace/วิดีโอ (มีคุกกี้/token)
export default defineConfig({
  testDir: './e2e',
  testMatch: /realtime\.multiuser\.spec\.ts/,
  workers: 1,
  retries: 0,
  timeout: 180_000,
  reporter: [['list']],
  use: { baseURL: 'http://127.0.0.1:5173', trace: 'off', locale: 'th-TH', channel: process.env.PW_CHANNEL || undefined },
})
