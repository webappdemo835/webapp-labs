// เซิร์ฟเวอร์จำลองสำหรับทดสอบสถานะ empty: ตอบ 200 พร้อมรายการว่างที่ถูกตามสัญญา
// รัน: node empty-api.mjs   (พอร์ต 8199, อนุญาต origin http://127.0.0.1:5173)
import http from 'node:http'

const PORT = 8199
const ORIGIN = 'http://127.0.0.1:5173'
const BODY = JSON.stringify({
  data: [],
  links: { first: 'http://127.0.0.1:8199/api/v1/tasks?page=1', last: 'http://127.0.0.1:8199/api/v1/tasks?page=1', prev: null, next: null },
  meta: { current_page: 1, last_page: 1, per_page: 50, total: 0 },
})
const CORS = {
  'Access-Control-Allow-Origin': ORIGIN,
  'Access-Control-Allow-Methods': 'GET, OPTIONS',
  'Access-Control-Allow-Headers': 'authorization, content-type, accept',
  Vary: 'Origin',
}

http
  .createServer((req, res) => {
    if (req.method === 'OPTIONS') {
      res.writeHead(204, CORS)
      res.end()
      return
    }
    res.writeHead(200, { ...CORS, 'Content-Type': 'application/json' })
    res.end(BODY)
  })
  .listen(PORT, '127.0.0.1', () => console.log(`empty-api: http://127.0.0.1:${PORT}`))
