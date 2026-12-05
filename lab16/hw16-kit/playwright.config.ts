import { defineConfig, devices } from '@playwright/test'

// ตรึงสภาพแวดล้อมให้การเรนเดอร์สม่ำเสมอ (visual regression ต้องสร้าง baseline ในสภาพแวดล้อมเดียวกับที่รัน)
// รันกับ build จริง (vite preview) ที่ 127.0.0.1:5173 และ Laravel ที่ผู้ทดสอบเริ่มเองก่อน (ดู README)
export default defineConfig({
  testDir: './e2e',
  testMatch: /.*\.(spec|setup)\.ts/,
  fullyParallel: false, // ฐานสาธิตเดียวร่วมกัน
  workers: 1,
  retries: 0, // ค่าที่แจกนักศึกษา: ไม่ retry และไม่เก็บ trace (trace มี header/คุกกี้/DOM — ห้ามส่ง)
  reporter: [['list'], ['html', { open: 'never' }]],
  forbidOnly: true,
  expect: { toHaveScreenshot: { maxDiffPixelRatio: 0.01 } },
  use: {
    baseURL: 'http://127.0.0.1:5173',
    trace: 'off',
    locale: 'th-TH',
    timezoneId: 'Asia/Bangkok',
    colorScheme: 'light',
    viewport: { width: 1280, height: 800 },
    deviceScaleFactor: 1,
  },
  projects: [
    { name: 'setup', testMatch: /auth\.setup\.ts/ },
    {
      name: 'member',
      dependencies: ['setup'],
      use: { ...devices['Desktop Chrome'], channel: 'chromium', storageState: 'e2e/.auth/member.json', viewport: { width: 1280, height: 800 } },
      testIgnore: [/auth\.setup\.ts/, /\.(anon|admin)\.spec\.ts/],
    },
    {
      name: 'admin',
      dependencies: ['setup'],
      use: { ...devices['Desktop Chrome'], channel: 'chromium', storageState: 'e2e/.auth/admin.json', viewport: { width: 1280, height: 800 } },
      testMatch: /.*\.admin\.spec\.ts/,
    },
    {
      // storageState ว่าง: เคส redirect / login ผิด / logout ไม่ปนเซสชันของใคร
      name: 'unauthenticated',
      use: { ...devices['Desktop Chrome'], channel: 'chromium', storageState: { cookies: [], origins: [] }, viewport: { width: 1280, height: 800 } },
      testMatch: /.*\.anon\.spec\.ts/,
    },
  ],
  // build จริงแล้ว preview ที่ 5173 (strictPort): ถ้า dev server ยังเปิดอยู่ Playwright ล้มทันที ไม่ไปใช้เซิร์ฟเวอร์เก่า — หยุด dev ก่อนเสมอ
  webServer: {
    command: 'npm run build && npm run preview',
    url: 'http://127.0.0.1:5173',
    reuseExistingServer: false,
    timeout: 120_000,
  },
})
