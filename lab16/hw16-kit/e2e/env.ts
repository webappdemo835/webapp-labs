// รหัสผ่านสาธิตอ่านจากตัวแปรสภาพแวดล้อม (PowerShell: $env:PW_PASSWORD = Read-Host 'รหัสสาธิต') — ไม่พิมพ์/ไม่ใส่ในโค้ด/ภาพ
export const PASSWORD = process.env.PW_PASSWORD ?? ''
export const API = process.env.E2E_API_URL ?? 'http://127.0.0.1:8000'
export const WEB = 'http://127.0.0.1:5173'
export const MEMBER = { email: 'somying@example.com', name: 'สมหญิง', id: 2 }
export const ADMIN = { email: 'somchai@example.com', name: 'สมชาย', id: 1 }
export const OTHER_MEMBER = { email: 'somsak@example.com', name: 'สมศักดิ์', id: 3 }
if (!PASSWORD) throw new Error('ตั้งตัวแปร PW_PASSWORD ก่อนรัน (รหัสผ่านสาธิต)')
